document.addEventListener('DOMContentLoaded', () => {
    // 1. Menú móvil responsivo
    const navToggle = document.getElementById('navToggle');
    const navMenu = document.getElementById('navMenu');
    if (navToggle && navMenu) {
        navToggle.addEventListener('click', () => {
            navMenu.classList.toggle('open');
        });
    }

    // 2. Envío asíncrono de comentarios (Fetch API)
    const commentForm = document.getElementById('commentForm');
    if (commentForm) {
        commentForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(commentForm);
            const btn = commentForm.querySelector('button[type="submit"]');
            btn.disabled = true;

            try {
                const res = await fetch('index.php?r=comment_add', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();

                if (!data.ok) {
                    alert(data.error || 'Error al publicar el comentario.');
                } else {
                    const noMsg = document.getElementById('noCommentsMsg');
                    if (noMsg) noMsg.remove();

                    const list = document.getElementById('commentsList');
                    const div = document.createElement('div');
                    div.className = 'comment-item';
                    div.innerHTML = `
                        <div class="comment-header">
                            <strong>${data.comment.username}</strong>
                            <span>${data.comment.created_at}</span>
                        </div>
                        <p>${data.comment.body.replace(/\n/g, '<br>')}</p>
                    `;
                    list.appendChild(div);

                    const counter = document.getElementById('commentCount');
                    if (counter) counter.textContent = String(parseInt(counter.textContent, 10) + 1);
                    commentForm.reset();
                }
            } catch (err) {
                alert('Error de red al enviar el comentario.');
            } finally {
                btn.disabled = false;
            }
        });
    }

    // 3. Lightbox nativo para Galería
    const lightbox = document.getElementById('lightbox');
    const lightboxImg = document.getElementById('lightboxImg');
    const lightboxCaption = document.getElementById('lightboxCaption');
    const lightboxClose = document.getElementById('lightboxClose');

    document.querySelectorAll('.gallery-trigger').forEach(img => {
        img.addEventListener('click', () => {
            lightboxImg.src = img.dataset.full;
            lightboxCaption.textContent = img.dataset.caption || '';
            lightbox.classList.add('open');
        });
    });

    if (lightbox && lightboxClose) {
        lightboxClose.addEventListener('click', () => lightbox.classList.remove('open'));
        lightbox.addEventListener('click', (e) => {
            if (e.target === lightbox) lightbox.classList.remove('open');
        });
    }
});
