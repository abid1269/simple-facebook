document.addEventListener('DOMContentLoaded', function() {
    // --- Feed Logic ---
    const newPostForm = document.getElementById('new-post-form');
    const feed = document.getElementById('feed');

    // Keep all database/user-provided content out of executable HTML.
    const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));
    const postId = value => Number.isSafeInteger(Number(value)) && Number(value) > 0 ? Number(value) : 0;
    const mediaName = value => /^[a-zA-Z0-9._-]+$/.test(String(value ?? '')) ? encodeURIComponent(value) : '';
    const csrf = newPostForm?.querySelector('input[name="csrf"]')?.value || '';
    function renderMedia(post) {
        const name = mediaName(post.media_path);
        if (!name) return '';
        const url = 'uploads/posts/' + name;
        if (post.media_type === 'image') return `<img src="${url}" alt="Photo shared by ${escapeHtml(post.username)}" loading="lazy" class="post-media">`;
        if (post.media_type === 'video') return `<video controls playsinline preload="metadata" class="post-media"><source src="${url}">Your browser does not support video playback.</video>`;
        return '';
    }
    async function loadFeed() {
        if (!feed) return;
        const response = await fetch('post.php?action=get_posts', {credentials:'same-origin'});
        if (!response.ok) throw new Error('Could not load feed');
        const posts = await response.json();
        feed.replaceChildren();
        if (!posts.length) {
            const empty = document.createElement('p');
            empty.className = 'social-panel';
            empty.style.padding = '26px';
            empty.textContent = 'Your feed is empty. Share a moment or explore the community.';
            feed.appendChild(empty);
            return;
        }
        posts.forEach(post => {
            const id = postId(post.id), uid = postId(post.user_id);
            if (!id || !uid) return;
            const profileImage = mediaName(post.profile_image) || 'default.png';
            const card = document.createElement('article');
            card.className = 'post';
            card.id = 'post-' + id;
            const date = post.created_at ? new Date(String(post.created_at).replace(' ', 'T')) : null;
            const dateText = date && !Number.isNaN(date.valueOf()) ? date.toLocaleDateString(undefined,{month:'short',day:'numeric'}) : '';
            card.innerHTML = `
              <div class="post-header">
                <img src="uploads/${profileImage}" alt="" class="profile-pic-small" loading="lazy">
                <div class="post-author"><a href="profile.php?id=${uid}"><strong>${escapeHtml(post.username)}</strong></a><small>${escapeHtml(dateText)}</small></div>
              </div>
              ${renderMedia(post) ? '<div class="post-media-container">' + renderMedia(post) + '</div>' : ''}
              <div class="post-actions">
                <button class="like-btn" type="button" data-post-id="${id}" aria-label="Like" aria-pressed="${Boolean(Number(post.liked))}"><i class="${Number(post.liked)?'fa-solid':'fa-regular'} fa-heart" aria-hidden="true"></i></button>
                <button class="comment-btn" type="button" aria-label="View comments" aria-expanded="false"><i class="fa-regular fa-comment" aria-hidden="true"></i></button>
                <button class="share-btn" type="button" data-post-id="${id}" aria-label="Share post"><i class="fa-regular fa-paper-plane" aria-hidden="true"></i></button>
                <button class="save-btn" type="button" data-post-id="${id}" aria-label="Save post" aria-pressed="${Boolean(Number(post.saved))}"><i class="${Number(post.saved)?'fa-solid':'fa-regular'} fa-bookmark" aria-hidden="true"></i></button>
              </div>
              <div class="post-stats">${Number(post.likes)||0} likes</div>
              <p class="post-content">${escapeHtml(post.content)}</p>
              <div class="comments-section" hidden></div>`;
            setupComments(card, id);
            feed.appendChild(card);
        });
    }

    if (newPostForm) {
        const feedback = document.getElementById('upload-feedback');
        const progress = document.getElementById('upload-progress');
        const status = document.getElementById('upload-status');
        const uploadLabel = feedback?.querySelector('label');
        const submitButton = newPostForm.querySelector('button[type="submit"]');
        const fileInput = document.getElementById('media-input');
        const maxVideoBytes = 200 * 1024 * 1024;
        const maxImageBytes = 10 * 1024 * 1024;

        function showStatus(message, percent, showBar = true) {
            if (!feedback) return;
            feedback.hidden = false;
            status.textContent = message;
            progress.hidden = !showBar;
            if (showBar) progress.value = percent;
            if (uploadLabel) uploadLabel.textContent = showBar ? 'Uploading media' : 'Processing upload';
        }

        newPostForm.addEventListener('submit', function (event) {
            event.preventDefault();
            if (submitButton.disabled) return;
            const file = fileInput.files[0];
            if (file) {
                const isImage = file.type.startsWith('image/') || ['.jpg', '.jpeg', '.png', '.gif'].some(ext => file.name.toLowerCase().endsWith(ext));
                if (file.size > (isImage ? maxImageBytes : maxVideoBytes)) {
                    showStatus(isImage ? 'Image limit is 10 MB.' : 'Video limit is 200 MB.', 0, false);
                    return;
                }
            }
            const formData = new FormData(newPostForm);
            const xhr = new XMLHttpRequest();
            submitButton.disabled = true;
            const initialText = submitButton.textContent;
            submitButton.textContent = 'Uploading…';
            showStatus('Starting upload…', 0, Boolean(file));

            xhr.open('POST', 'post.php?action=create_post');
            xhr.responseType = 'json';
            xhr.upload.addEventListener('progress', event => {
                if (!event.lengthComputable) return;
                const pct = Math.min(100, Math.round(event.loaded * 100 / event.total));
                showStatus('Uploading: ' + pct + '%', pct);
            });
            xhr.upload.addEventListener('load', () => {
                showStatus(file && !file.type.startsWith('image/') ? 'Upload complete. Converting video to MP4…' : 'Saving post…', 100, false);
                submitButton.textContent = 'Processing…';
            });
            xhr.addEventListener('load', () => {
                const data = xhr.response;
                if (xhr.status >= 200 && xhr.status < 300 && data && data.success) {
                    newPostForm.reset();
                    showStatus('Post published successfully.', 100, false);
                    loadFeed().catch(() => { showStatus('Published. Refresh to see your post.', 100, false); });
                } else {
                    showStatus((data && data.error) || 'Upload failed. Try again.', 0, false);
                }
            });
            xhr.addEventListener('error', () => showStatus('Network error during upload or conversion.', 0, false));
            xhr.addEventListener('timeout', () => showStatus('Server timed out during processing.', 0, false));
            xhr.addEventListener('abort', () => showStatus('Upload cancelled.', 0, false));
            xhr.addEventListener('loadend', () => {
                submitButton.disabled = false;
                submitButton.textContent = initialText;
            });
            xhr.send(formData);
        });
    }

    if (feed) {
        feed.addEventListener('click', async event => {
            const button = event.target.closest('button[data-post-id]');
            if (!button || button.disabled) return;
            const id = button.dataset.postId;
            if (button.classList.contains('share-btn')) {
                const url = new URL('index.php#post-' + id, location.href).href;
                if (navigator.share) {
                    try { await navigator.share({title:'Luma post',url}); } catch (_) {}
                } else if (navigator.clipboard) {
                    await navigator.clipboard.writeText(url);
                    button.setAttribute('aria-label', 'Link copied');
                }
                return;
            }
            if (!(button.classList.contains('like-btn') || button.classList.contains('save-btn'))) return;
            button.disabled = true;
            try {
                const save = button.classList.contains('save-btn');
                const body = new URLSearchParams({post_id:id,csrf});
                const response = await fetch(save ? 'social.php?action=save' : 'like.php',{method:'POST',body,credentials:'same-origin'});
                if (!response.ok) throw new Error('Could not update post.');
                const data = await response.json();
                const active = save ? Boolean(data.saved) : Boolean(data.liked);
                button.setAttribute('aria-pressed',String(active));
                const icon = button.querySelector('i');
                if (icon) { icon.classList.toggle('fa-solid',active);icon.classList.toggle('fa-regular',!active); }
                if (!save) {
                    const label = button.closest('.post')?.querySelector('.post-stats');
                    if (label) label.textContent = Number(data.likes || 0) + ' likes';
                }
            } catch (error) {
                alert(error.message || 'Please try again.');
            } finally { button.disabled = false; }
        });
        loadFeed().catch(error => { feed.textContent = error.message; });
    }

    // --- Profile Page Logic ---
    // (Keep all the existing profile modal and form logic from the previous step)
    const editProfileBtn = document.getElementById('edit-profile-btn');
    const editProfileModal = document.getElementById('edit-profile-modal');
    const closeBtn = document.querySelector('.close-btn');
    const editProfileForm = document.getElementById('edit-profile-form');
    const uploadPicForm = document.getElementById('upload-pic-form');

    if (editProfileBtn) {
        editProfileBtn.onclick = () => editProfileModal.style.display = 'block';
    }
    if (closeBtn) {
        closeBtn.onclick = () => editProfileModal.style.display = 'none';
    }
    window.onclick = (event) => {
        if (event.target == editProfileModal) {
            editProfileModal.style.display = 'none';
        }
    }
    if(editProfileForm) {
        editProfileForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const response = await fetch('profile.php', { method: 'POST', body: formData });
            if(response.ok) { location.reload(); } else { alert('Failed to save profile.'); }
        });
    }
    if(uploadPicForm) {
        uploadPicForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const response = await fetch('upload.php', { method: 'POST', body: formData });
            if(response.ok) { location.reload(); } else { alert('Upload failed.'); }
        });
    }
});
function setupComments(card, postId) {
    const button = card.querySelector('.comment-btn');
    const section = card.querySelector('.comments-section');
    section.hidden = true; button.setAttribute('aria-expanded', 'false');
    const list = document.createElement('div'); const status = document.createElement('p');
    status.setAttribute('role', 'status');
    const form = document.createElement('form'); const input = document.createElement('input'); const submit = document.createElement('button');
    input.type = 'text'; input.placeholder = 'Write a comment...'; input.maxLength = 1000; input.required = true; input.setAttribute('aria-label', 'Write a comment');
    submit.type = 'submit'; submit.textContent = 'Post'; submit.disabled = true;
    form.append(input, submit); section.append(list, status, form);
    let csrf = '';
    const render = data => { csrf = data.csrf; list.replaceChildren(); if (!data.comments.length) { const empty = document.createElement('p'); empty.textContent = 'No comments yet'; list.append(empty); } data.comments.forEach(item => { const row = document.createElement('div'); const name = document.createElement('strong'); const body = document.createElement('p'); name.textContent = item.username; body.textContent = item.comment; row.append(name, body); list.append(row); }); };
    const load = async () => { status.textContent = 'Loading...'; submit.disabled = true; try { const response = await fetch('comments.php?post_id=' + encodeURIComponent(postId)); const data = await response.json(); if (!response.ok) throw new Error(data.error || 'Could not load comments'); render(data); status.textContent = ''; submit.disabled = false; } catch (error) { status.textContent = error.message || 'Could not load comments'; } };
    button.addEventListener('click', () => { section.hidden = !section.hidden; button.setAttribute('aria-expanded', String(!section.hidden)); if (!section.hidden) load(); });
    form.addEventListener('submit', async event => { event.preventDefault(); if (!csrf || !input.value.trim()) return; submit.disabled = true; status.textContent = 'Posting...'; try { const body = new URLSearchParams({post_id: String(postId), csrf, comment: input.value}); const response = await fetch('comments.php', {method: 'POST', body}); const data = await response.json(); if (!response.ok) throw new Error(data.error || 'Could not post comment'); render(data); input.value = ''; status.textContent = ''; } catch (error) { status.textContent = error.message || 'Could not post comment'; } finally { submit.disabled = false; } });
}