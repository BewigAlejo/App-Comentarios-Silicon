const API_URL = 'api/comments.php';
const REPLIES_API_URL = 'api/replies.php';

document.addEventListener('DOMContentLoaded', () => {
    loadComments();
    setupForm();
    setupReplyForms();
});

function setupForm() {
    const form = document.getElementById('commentForm');
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        
        const author = document.getElementById('author').value.trim();
        const content = document.getElementById('content').value.trim();
        
        if (!author || !content) {
            showMessage('Por favor completá todos los campos', 'error');
            return;
        }
        
        try {
            const response = await fetch(API_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ author, content })
            });
            
            const data = await response.json();
            
            if (data.success) {
                document.getElementById('commentForm').reset();
                showMessage('Comentario publicado correctamente', 'success');
                loadComments();
            } else {
                showMessage(data.error || 'Error al publicar', 'error');
            }
        } catch (error) {
            showMessage('Error de conexión', 'error');
        }
    });
}

function setupReplyForms() {
    const container = document.getElementById('commentsContainer');

    container.addEventListener('submit', async (e) => {
        const form = e.target.closest('.reply-form');
        if (!form) return;

        e.preventDefault();

        const author = form.elements.author.value;
        const content = form.elements.content.value;
        const contentLength = Array.from(content).length;

        if (!author.trim() || !content.trim()) {
            showMessage('Autor y respuesta son requeridos', 'error');
            return;
        }

        if (contentLength < 3) {
            showMessage('La respuesta debe tener al menos 3 caracteres', 'error');
            return;
        }

        if (contentLength > 500) {
            showMessage('La respuesta no puede superar los 500 caracteres', 'error');
            return;
        }

        try {
            const response = await fetch(REPLIES_API_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    comment_id: form.dataset.commentId,
                    author,
                    content
                })
            });

            const data = await response.json();

            if (data.success) {
                form.reset();
                await loadComments();
                showMessage('Respuesta publicada correctamente', 'success');
            } else {
                showMessage(data.error || 'Error al responder', 'error');
            }
        } catch (error) {
            showMessage('Error de conexión', 'error');
        }
    });
}

async function loadComments() {
    const container = document.getElementById('commentsContainer');
    
    try {
        const response = await fetch(API_URL);
        const data = await response.json();
        
        if (data.success && data.comments.length > 0) {
            document.getElementById('commentCount').textContent = `(${data.comments.length})`;
            container.innerHTML = data.comments.map(renderComment).join('');
        } else {
            document.getElementById('commentCount').textContent = '(0)';
            container.innerHTML = '<p class="empty-state">No hay comentarios todavía. ¡Sé el primero en comentar!</p>';
        }
    } catch (error) {
        container.innerHTML = '<p class="error-message">Error al cargar comentarios</p>';
    }
}

function renderComment(comment) {
    const commentId = escapeHtml(String(comment.id));
    const replies = Array.isArray(comment.replies) ? comment.replies : [];

    return `
        <div class="comment-card" data-id="${commentId}">
            <div class="comment-header">
                <span class="comment-author">${escapeHtml(comment.author)}</span>
                <span class="comment-date">${formatDate(comment.created_at)}</span>
            </div>
            <div class="comment-content">${escapeHtml(comment.content)}</div>
            <div class="replies-list">
                ${replies.map(renderReply).join('')}
            </div>
            <form class="reply-form" data-comment-id="${commentId}">
                <h3>Responder</h3>
                <div class="form-group">
                    <label for="reply-author-${commentId}">Nombre:</label>
                    <input type="text" id="reply-author-${commentId}" name="author" required placeholder="Tu nombre">
                </div>
                <div class="form-group">
                    <label for="reply-content-${commentId}">Respuesta:</label>
                    <textarea id="reply-content-${commentId}" name="content" required minlength="3" maxlength="500" rows="3" placeholder="Escribí tu respuesta..."></textarea>
                </div>
                <button type="submit" class="btn-primary">Responder</button>
            </form>
        </div>
    `;
}

function renderReply(reply) {
    return `
        <article class="reply-card">
            <div class="reply-header">
                <span class="reply-author">${escapeHtml(reply.author)}</span>
                <span class="reply-date">${formatDate(reply.created_at)}</span>
            </div>
            <div class="reply-content">${escapeHtml(reply.content)}</div>
        </article>
    `;
}

function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('es-AR', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function showMessage(text, type) {
    const existing = document.querySelector('.error-message, .success-message');
    if (existing) existing.remove();
    
    const msg = document.createElement('div');
    msg.className = type === 'error' ? 'error-message' : 'success-message';
    msg.textContent = text;
    
    const form = document.querySelector('.comment-form');
    form.insertBefore(msg, form.firstChild);
    
    setTimeout(() => msg.remove(), 3000);
}
