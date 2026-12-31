document.addEventListener('DOMContentLoaded', () => {
    // 1. Menú móvil responsivo
    const navToggle = document.getElementById('navToggle');
    const navMenu = document.getElementById('navMenu');
    if (navToggle && navMenu) {
        navToggle.addEventListener('click', () => {
            navMenu.classList.toggle('open');
        });
    }

    // 2. Envío asíncrono de comentarios (Fetch API -> URL amigable en data-url)
    const commentForm = document.getElementById('commentForm');
    if (commentForm) {
        commentForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(commentForm);
            const btn = commentForm.querySelector('button[type="submit"]');
            if (btn) btn.disabled = true;

            // La vista inyecta la URL amigable (respeta base_url); fallback legacy.
            const endpoint = commentForm.dataset.url || 'index.php?r=comment_add';

            try {
                const res = await fetch(endpoint, {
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
                    if (list) {
                        // Construcción segura del nodo: textContent, nunca innerHTML con datos.
                        const item = document.createElement('div');
                        item.className = 'comment-item';

                        const header = document.createElement('div');
                        header.className = 'comment-header';

                        const strong = document.createElement('strong');
                        strong.textContent = data.comment.username;

                        const time = document.createElement('span');
                        time.textContent = data.comment.created_at;

                        header.appendChild(strong);
                        header.appendChild(time);

                        const p = document.createElement('p');
                        p.textContent = data.comment.body;

                        item.appendChild(header);
                        item.appendChild(p);
                        list.appendChild(item);
                    }

                    const counter = document.getElementById('commentCount');
                    if (counter) counter.textContent = String(parseInt(counter.textContent, 10) + 1);
                    commentForm.reset();
                }
            } catch (err) {
                alert('Error de red al enviar el comentario.');
            } finally {
                if (btn) btn.disabled = false;
            }
        });
    }

    // 3. Lightbox para Galería (defensivo: solo si el tema incluye sus elementos)
    const lightbox = document.getElementById('lightbox');
    const lightboxImg = document.getElementById('lightboxImg');
    const lightboxCaption = document.getElementById('lightboxCaption');
    const lightboxClose = document.getElementById('lightboxClose');

    if (lightbox && lightboxImg && lightboxCaption) {
        document.querySelectorAll('.gallery-trigger').forEach((img) => {
            img.addEventListener('click', () => {
                lightboxImg.src = img.dataset.full || '';
                lightboxImg.alt = img.alt || '';
                lightboxCaption.textContent = img.dataset.caption || '';
                lightbox.classList.add('open');
            });
        });

        if (lightboxClose) {
            lightboxClose.addEventListener('click', () => lightbox.classList.remove('open'));
        }
        lightbox.addEventListener('click', (e) => {
            if (e.target === lightbox) lightbox.classList.remove('open');
        });
    }
});
