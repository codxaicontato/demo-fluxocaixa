document.addEventListener('DOMContentLoaded', function() {
    initSidebar();
    initAlerts();
    initTooltips();
    initConfirmations();
    initSearch();
    initMoneyInputs();
});

function initSidebar() {
    const sidebar = document.getElementById('sidebar');
    if (!sidebar) return;

    const mediaQuery = window.matchMedia('(max-width: 991.98px)');
    
    function handleResize(e) {
        if (!e.matches) {
            sidebar.classList.remove('active');
            document.body.style.overflow = '';
        }
    }
    
    mediaQuery.addEventListener('change', handleResize);
}

function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    if (!sidebar) return;
    
    sidebar.classList.toggle('active');
    
    if (sidebar.classList.contains('active')) {
        document.body.style.overflow = 'hidden';
        
        const overlay = document.createElement('div');
        overlay.id = 'sidebar-overlay';
        overlay.style.cssText = `
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 999;
        `;
        overlay.onclick = toggleSidebar;
        document.body.appendChild(overlay);
    } else {
        document.body.style.overflow = '';
        const overlay = document.getElementById('sidebar-overlay');
        if (overlay) overlay.remove();
    }
}

function initAlerts() {
    const alerts = document.querySelectorAll('.alert-dismissible');
    
    alerts.forEach(alert => {
        setTimeout(() => {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });
}

function initTooltips() {
    const tooltips = document.querySelectorAll('[title]');
    tooltips.forEach(el => {
        if (el.title && !el.hasAttribute('data-bs-toggle')) {
            new bootstrap.Tooltip(el);
        }
    });
}

function initConfirmations() {
    document.querySelectorAll('form[data-confirm]').forEach(form => {
        form.addEventListener('submit', function(e) {
            const message = this.dataset.confirm || 'Tem certeza que deseja continuar?';
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });
}

function initSearch() {
    const globalSearch = document.getElementById('globalSearch');
    if (!globalSearch) return;
    
    let searchTimeout;
    
    globalSearch.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        const query = this.value.trim();
        
        if (query.length < 2) return;
        
        searchTimeout = setTimeout(() => {
            console.log('Buscando:', query);
        }, 300);
    });
    
    globalSearch.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            const query = this.value.trim();
            if (query) {
                window.location.href = `/receitas?busca=${encodeURIComponent(query)}`;
            }
        }
    });
}

function initMoneyInputs() {
    document.querySelectorAll('.money-input').forEach(input => {
        input.addEventListener('input', function(e) {
            let value = this.value.replace(/\D/g, '');
            
            if (value.length === 0) {
                this.value = '';
                return;
            }
            
            value = (parseInt(value) / 100).toFixed(2);
            
            const parts = value.split('.');
            parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            
            this.value = parts.join(',');
        });
        
        if (input.value && !input.value.includes(',')) {
            const value = parseFloat(input.value);
            if (!isNaN(value)) {
                input.value = value.toFixed(2).replace('.', ',');
            }
        }
    });
}

function formatCurrency(value) {
    return new Intl.NumberFormat('pt-BR', {
        style: 'currency',
        currency: 'BRL'
    }).format(value);
}

function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('pt-BR');
}

function showToast(message, type = 'success') {
    const toastContainer = document.getElementById('toast-container') || createToastContainer();
    
    const toast = document.createElement('div');
    toast.className = `toast align-items-center text-white bg-${type} border-0`;
    toast.setAttribute('role', 'alert');
    toast.innerHTML = `
        <div class="d-flex">
            <div class="toast-body">
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'} me-2"></i>
                ${message}
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    `;
    
    toastContainer.appendChild(toast);
    const bsToast = new bootstrap.Toast(toast, { delay: 4000 });
    bsToast.show();
    
    toast.addEventListener('hidden.bs.toast', () => toast.remove());
}

function createToastContainer() {
    const container = document.createElement('div');
    container.id = 'toast-container';
    container.className = 'toast-container position-fixed bottom-0 end-0 p-3';
    container.style.zIndex = '1100';
    document.body.appendChild(container);
    return container;
}

function showLoading(element) {
    const originalContent = element.innerHTML;
    element.disabled = true;
    element.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Carregando...';
    
    return function hideLoading() {
        element.disabled = false;
        element.innerHTML = originalContent;
    };
}

async function fetchData(url, options = {}) {
    const defaultOptions = {
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        }
    };
    
    try {
        const response = await fetch(url, { ...defaultOptions, ...options });
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        return await response.json();
    } catch (error) {
        console.error('Fetch error:', error);
        showToast('Erro ao carregar dados. Tente novamente.', 'danger');
        throw error;
    }
}

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

function throttle(func, limit) {
    let inThrottle;
    return function(...args) {
        if (!inThrottle) {
            func.apply(this, args);
            inThrottle = true;
            setTimeout(() => inThrottle = false, limit);
        }
    };
}

document.querySelectorAll('.animate-fade-in').forEach((el, index) => {
    if (!el.style.animationDelay) {
        el.style.animationDelay = `${index * 0.05}s`;
    }
});

window.FluxoCaixa = {
    formatCurrency,
    formatDate,
    showToast,
    showLoading,
    fetchData,
    debounce,
    throttle
};

