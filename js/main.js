document.addEventListener('DOMContentLoaded', function() {
    // --- Feed Logic ---
    const newPostForm = document.getElementById('new-post-form');
    const feed = document.getElementById('feed');

    // Function to render media (image or video)
    function renderMedia(post) {
        if (!post.media_path || !post.media_type) {
            return ''; // No media, return empty string
        }

        const mediaUrl = `uploads/posts/${post.media_path}`;

        if (post.media_type === 'image') {
            return `<img src="${mediaUrl}" alt="Post Image" class="post-media">`;
        } else if (post.media_type === 'video') {
            return `
                <video controls class="post-media">
                    <source src="${mediaUrl}" type="video/mp4">
                    Your browser does not support the video tag.
                </video>
            `;
        }
        return '';
    }

    async function loadFeed() {
        if (!feed) return;
        
        const response = await fetch('post.php?action=get_posts');
        const posts = await response.json();
        feed.innerHTML = '';
        posts.forEach(post => {
            const postElement = document.createElement('div');
            postElement.className = 'post';
            postElement.innerHTML = `
                <div class="post-header">
                    <img src="uploads/${post.profile_image}" class="profile-pic-small">
                    <a href="profile.php?id=${post.user_id}"><strong>${post.username}</strong></a>
                </div>
                <p class="post-content">${post.content}</p>
                <div class="post-media-container">
                    ${renderMedia(post)}
                </div>
                <div class="post-actions">
                    <button class="like-btn" data-post-id="${post.id}">Like (${post.likes})</button>
                    <button class="comment-btn">Comment</button>
                </div>
                <div class="comments-section"></div>
            `;
            setupComments(postElement, post.id);
            feed.appendChild(postElement);
        });
    }

    if (newPostForm) {
        newPostForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            // Use FormData to send text and file data
            const formData = new FormData(this);

            try {
                const response = await fetch('post.php?action=create_post', { 
                    method: 'POST', 
                    body: formData  // No need to set Content-Type header, browser does it for FormData
                });

                if (response.ok) {
                    this.reset(); // Clear the form fields and file input
                    loadFeed();
                } else {
                    const errorData = await response.json();
                    alert(`Error: ${errorData.error}`);
                }
            } catch (error) {
                console.error('An error occurred:', error);
                alert('An unexpected error occurred. Please try again.');
            }
        });
    }

    if (feed) {
        feed.addEventListener('click', async function(e) {
            if (e.target.classList.contains('like-btn')) {
                const postId = e.target.dataset.postId;
                const formData = new FormData();
                formData.append('post_id', postId);

                await fetch('like.php', { method: 'POST', body: formData });
                loadFeed();
            }
        });
        loadFeed(); // Initial load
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