
let currentComment = null;
let originalRows = [];

document.addEventListener('DOMContentLoaded', function() {
    console.log('Admin panel loaded');
    initializeEventListeners();
    saveOriginalRows();
});

function saveOriginalRows() {
    const rows = document.querySelectorAll('tbody tr');
    rows.forEach(row => originalRows.push(row.cloneNode(true)));
}

function initializeEventListeners() {
    window.onclick = function(event) {
        const modal = document.getElementById('commentModal');
        if (event.target == modal) {
            closeModal();
        }
    };
    
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            closeModal();
        }
    });
}

function selectAll() {
    document.querySelectorAll('.comment-checkbox').forEach(cb => cb.checked = true);
    updateSelectAllCheckbox();
}

function deselectAll() {
    document.querySelectorAll('.comment-checkbox').forEach(cb => cb.checked = false);
    updateSelectAllCheckbox();
}

function toggleAll(source) {
    document.querySelectorAll('.comment-checkbox').forEach(cb => cb.checked = source.checked);
}

function updateSelectAllCheckbox() {
    const checkboxes = document.querySelectorAll('.comment-checkbox');
    const selectAllCheckbox = document.getElementById('selectAll');
    
    if (selectAllCheckbox) {
        const allChecked = Array.from(checkboxes).every(cb => cb.checked);
        const anyChecked = Array.from(checkboxes).some(cb => cb.checked);
        
        selectAllCheckbox.checked = allChecked;
        selectAllCheckbox.indeterminate = !allChecked && anyChecked;
    }
}

function viewComment(comment) {
    currentComment = comment;
    const details = document.getElementById('commentDetails');
    
    if (details) {
        details.innerHTML = `
            <p><strong>Автор:</strong> ${escapeHtml(comment.username)} (${escapeHtml(comment.email)})</p>
            <p><strong>Пост:</strong> <a href="../post.php?id=${comment.post_id}" target="_blank">${escapeHtml(comment.post_title)}</a></p>
            <p><strong>Дата:</strong> ${formatDate(comment.created_at)}</p>
            <p><strong>Лайки:</strong> ${comment.likes}</p>
            <p><strong>Текст комментария:</strong></p>
            <div class="comment-full">${escapeHtml(comment.content).replace(/\n/g, '<br>')}</div>
        `;
    }
    
    openModal('commentModal');
}

function deleteCurrentComment() {
    if (currentComment && confirm('Удалить этот комментарий?')) {
        window.location.href = `?delete=${currentComment.id}`;
    }
}

function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.style.display = 'block';
        document.body.style.overflow = 'hidden';
    }
}

function closeModal() {
    const modals = document.querySelectorAll('.modal');
    modals.forEach(modal => {
        modal.style.display = 'none';
    });
    document.body.style.overflow = '';
    currentComment = null;
}

function filterComments(period) {
    const rows = document.querySelectorAll('tbody tr');
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    
    let visibleCount = 0;
    
    rows.forEach(row => {
        const dateCell = row.cells[5]?.innerText || '';
        const dateStr = dateCell.split('\n')[0].split(' ')[0];
        const [day, month, year] = dateStr.split('.');
        const commentDate = new Date(year, month - 1, day);
        commentDate.setHours(0, 0, 0, 0);
        
        let show = true;
        
        switch(period) {
            case 'today':
                show = commentDate.getTime() === today.getTime();
                break;
            case 'week':
                const weekAgo = new Date(today);
                weekAgo.setDate(today.getDate() - 7);
                show = commentDate >= weekAgo;
                break;
            case 'month':
                const monthAgo = new Date(today);
                monthAgo.setMonth(today.getMonth() - 1);
                show = commentDate >= monthAgo;
                break;
            default:
                show = true;
        }
        
        row.style.display = show ? '' : 'none';
        if (show) visibleCount++;
    });
    
    updateVisibleCount(visibleCount);
    
    document.querySelectorAll('.btn-filter').forEach(btn => {
        btn.classList.remove('active');
    });
    event.target.classList.add('active');
}

function updateVisibleCount(count) {
    let countEl = document.getElementById('visibleCount');
    if (!countEl) {
        countEl = document.createElement('div');
        countEl.id = 'visibleCount';
        countEl.className = 'visible-count';
        document.querySelector('.admin-actions').after(countEl);
    }
    countEl.textContent = `Показано: ${count} комментариев`;
    
    if (count === 0) {
        showNoResultsMessage(true);
    } else {
        showNoResultsMessage(false);
    }
}

function showNoResultsMessage(show) {
    let messageEl = document.getElementById('noResultsMessage');
    
    if (show) {
        if (!messageEl) {
            messageEl = document.createElement('div');
            messageEl.id = 'noResultsMessage';
            messageEl.className = 'alert alert-info';
            messageEl.textContent = 'Нет комментариев за выбранный период';
            document.querySelector('.admin-table')?.after(messageEl);
        }
    } else if (messageEl) {
        messageEl.remove();
    }
}

function searchComments() {
    const searchText = document.getElementById('searchInput')?.value.toLowerCase().trim() || '';
    const rows = document.querySelectorAll('tbody tr');
    let visibleCount = 0;
    
    rows.forEach(row => {
        if (row.style.display === 'none') return;
        
        const commentText = row.cells[2]?.innerText.toLowerCase() || '';
        const authorText = row.cells[3]?.innerText.toLowerCase() || '';
        const postText = row.cells[4]?.innerText.toLowerCase() || '';
        
        const matches = searchText === '' || 
                       commentText.includes(searchText) || 
                       authorText.includes(searchText) || 
                       postText.includes(searchText);
        
        if (matches) {
            row.style.display = '';
            visibleCount++;
            
            if (searchText) {
                row.classList.add('highlight');
            } else {
                row.classList.remove('highlight');
            }
        } else {
            row.style.display = 'none';
            row.classList.remove('highlight');
        }
    });
    
    updateVisibleCount(visibleCount);
}

const style = document.createElement('style');
style.textContent = `
    .btn-filter.active {
        background: #007bff;
        color: white;
        border-color: #007bff;
    }
    .visible-count {
        margin: 10px 0;
        padding: 10px;
        background: #e9ecef;
        border-radius: 4px;
        font-weight: bold;
    }
`;
document.head.appendChild(style);

document.addEventListener('DOMContentLoaded', function() {
    const totalRows = document.querySelectorAll('tbody tr').length;
    updateVisibleCount(totalRows);
    
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        let timeout = null;
        searchInput.addEventListener('keyup', function() {
            clearTimeout(timeout);
            timeout = setTimeout(() => searchComments(), 300);
        });
    }
});

function searchComments() {
    const searchText = document.getElementById('searchInput')?.value.toLowerCase() || '';
    const rows = document.querySelectorAll('tbody tr');
    let visibleCount = 0;
    
    rows.forEach(row => {
        const commentText = row.cells[2]?.innerText.toLowerCase() || '';
        const authorText = row.cells[3]?.innerText.toLowerCase() || '';
        const postText = row.cells[4]?.innerText.toLowerCase() || '';
        
        const matches = commentText.includes(searchText) || 
                       authorText.includes(searchText) || 
                       postText.includes(searchText);
        
        row.style.display = matches ? '' : 'none';
        
        if (matches && searchText) {
            row.classList.add('highlight');
            visibleCount++;
        } else {
            row.classList.remove('highlight');
            if (matches) visibleCount++;
        }
    });
    
    showNoResultsMessage(visibleCount === 0);
}

function showNoResultsMessage(show) {
    let messageEl = document.getElementById('noResultsMessage');
    
    if (show) {
        if (!messageEl) {
            messageEl = document.createElement('div');
            messageEl.id = 'noResultsMessage';
            messageEl.className = 'alert alert-info';
            messageEl.textContent = 'Ничего не найдено';
            document.querySelector('.admin-table')?.after(messageEl);
        }
    } else if (messageEl) {
        messageEl.remove();
    }
}

function updateVisibleCount() {
    const visibleRows = document.querySelectorAll('tbody tr[style="display: "]').length;
    const countEl = document.getElementById('visibleCount');
    
    if (countEl) {
        countEl.textContent = `Показано: ${visibleRows}`;
    }
}

function exportComments() {
    const rows = [];
    const headers = ['ID', 'Комментарий', 'Автор', 'Email', 'Пост', 'Дата', 'Лайки'];
    rows.push(headers.join(','));
    
    document.querySelectorAll('tbody tr').forEach(row => {
        if (row.style.display !== 'none') {
            const rowData = [
                row.cells[1]?.innerText || '',
                `"${(row.cells[2]?.innerText || '').replace(/"/g, '""')}"`,
                `"${(row.cells[3]?.innerText || '').replace(/"/g, '""')}"`,
                `"${(row.cells[3]?.querySelector('small')?.innerText || '').replace(/"/g, '""')}"`,
                `"${(row.cells[4]?.innerText || '').replace(/"/g, '""')}"`,
                row.cells[5]?.innerText.split('\n')[0] || '',
                row.cells[6]?.innerText || ''
            ];
            rows.push(rowData.join(','));
        }
    });
    
    if (rows.length > 1) {
        const csv = rows.join('\n');
        const blob = new Blob(["\uFEFF" + csv], { type: 'text/csv;charset=utf-8;' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `comments_export_${formatDateForFile(new Date())}.csv`;
        a.click();
        window.URL.revokeObjectURL(url);
    } else {
        alert('Нет данных для экспорта');
    }
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleString('ru-RU', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function formatDateForFile(date) {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    const hours = String(date.getHours()).padStart(2, '0');
    const minutes = String(date.getMinutes()).padStart(2, '0');
    return `${year}${month}${day}_${hours}${minutes}`;
}

window.selectAll = selectAll;
window.deselectAll = deselectAll;
window.toggleAll = toggleAll;
window.viewComment = viewComment;
window.deleteCurrentComment = deleteCurrentComment;
window.closeModal = closeModal;
window.filterComments = filterComments;
window.searchComments = searchComments;
window.exportComments = exportComments;