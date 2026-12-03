/* ==========================================
   SigmaBuys Shopping & Comparison Logic
   ========================================== */

const MAX_COMPARE_ITEMS = 5;
const STORAGE_KEY = 'sigmabuys_compare_list';

// Maintain comparison state
let selectedCompareItems = [];

document.addEventListener('DOMContentLoaded', () => {
    loadCompareState();
    syncCheckboxesWithState();
    updateComparisonDrawerUI();
});

// Load stored selections from localStorage
function loadCompareState() {
    try {
        const stored = localStorage.getItem(STORAGE_KEY);
        selectedCompareItems = stored ? JSON.parse(stored) : [];
    } catch (e) {
        selectedCompareItems = [];
    }
}

// Save selections to localStorage
function saveCompareState() {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(selectedCompareItems));
}

// Handle Checkbox Change Event
function handleCompareCheckboxChange(checkbox, productId, productName) {
    if (checkbox.checked) {
        if (selectedCompareItems.length >= MAX_COMPARE_ITEMS) {
            checkbox.checked = false;
            showToast(
                `Comparison limit reached: You can compare a maximum of ${MAX_COMPARE_ITEMS} items at once. Remove an item to add "${productName}".`,
                true
            );
            return;
        }
        selectedCompareItems.push({ id: String(productId), name: productName });
        showToast(`"${productName}" added to comparison (${selectedCompareItems.length} of ${MAX_COMPARE_ITEMS})`);
    } else {
        selectedCompareItems = selectedCompareItems.filter(item => item.id !== String(productId));
        showToast(`"${productName}" removed from comparison`);
    }

    saveCompareState();
    updateComparisonDrawerUI();
}

// Sync UI Checkboxes on Page Load
function syncCheckboxesWithState() {
    const checkboxes = document.querySelectorAll('.compare-checkbox');
    checkboxes.forEach(cb => {
        const id = cb.getAttribute('data-product-id');
        cb.checked = selectedCompareItems.some(item => item.id === String(id));
    });
}

// Update Bottom Sticky Drawer
function updateComparisonDrawerUI() {
    const drawer = document.getElementById('comparison-drawer');
    const chipContainer = document.getElementById('drawer-chips');
    const countBadge = document.getElementById('compare-count');
    const compareBtn = document.getElementById('open-compare-btn');

    if (!drawer || !chipContainer) return;

    if (selectedCompareItems.length === 0) {
        drawer.classList.remove('active');
        return;
    }

    drawer.classList.add('active');
    if (countBadge) countBadge.textContent = selectedCompareItems.length;

    chipContainer.innerHTML = '';
    selectedCompareItems.forEach(item => {
        const chip = document.createElement('div');
        chip.className = 'chip';
        chip.innerHTML = `
            <span>${escapeHTML(item.name)}</span>
            <button class="chip-remove" onclick="removeCompareItem('${item.id}')" aria-label="Remove ${escapeHTML(item.name)}">&times;</button>
        `;
        chipContainer.appendChild(chip);
    });

    if (compareBtn) {
        const ids = selectedCompareItems.map(item => item.id).join(',');
        compareBtn.href = `compare.php?ids=${encodeURIComponent(ids)}`;
    }
}

// Remove item from drawer directly
function removeCompareItem(productId) {
    selectedCompareItems = selectedCompareItems.filter(item => item.id !== String(productId));
    
    // Uncheck box on grid if present
    const cb = document.querySelector(`.compare-checkbox[data-product-id="${productId}"]`);
    if (cb) cb.checked = false;

    saveCompareState();
    updateComparisonDrawerUI();
    showToast(`Item removed from comparison`);
}

// Clear all items
function clearAllCompare() {
    selectedCompareItems = [];
    document.querySelectorAll('.compare-checkbox').forEach(cb => cb.checked = false);
    saveCompareState();
    updateComparisonDrawerUI();
    showToast(`Comparison list cleared`);
}

// Toast Notifications Function
function showToast(message, isError = false) {
    let container = document.getElementById('toast-container');
    if (!container) return;

    const toast = document.createElement('div');
    toast.className = `toast-message ${isError ? 'toast-error' : 'toast-success'}`;
    toast.setAttribute('role', isError ? 'alert' : 'status');
    toast.textContent = message;

    container.appendChild(toast);

    setTimeout(() => {
        toast.classList.add('fade-out');
        setTimeout(() => toast.remove(), 300);
    }, 3500);
}

// Utility HTML escaper
function escapeHTML(str) {
    return str.replace(/[&<>'"]/g, 
        tag => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;' }[tag] || tag)
    );
}