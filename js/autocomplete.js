// Autocomplete functionality for medicine search

class Autocomplete {
    constructor(input, options = {}) {
        this.input = input;
        this.options = {
            minLength: 2,
            delay: 300,
            ...options
        };
        
        this.container = null;
        this.results = [];
        this.selectedIndex = -1;
        this.debouncedSearch = this.debounce(this.search.bind(this), this.options.delay);
        
        this.init();
    }
    
    init() {
        // Create dropdown container
        this.container = document.createElement('div');
        this.container.className = 'autocomplete-dropdown';
        this.container.style.cssText = `
            position: absolute;
            background: white;
            border: 1px solid #ddd;
            border-radius: 8px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            max-height: 300px;
            overflow-y: auto;
            z-index: 1000;
            display: none;
            width: ${this.input.offsetWidth}px;
        `;
        
        this.input.parentNode.appendChild(this.container);
        
        // Event listeners
        this.input.addEventListener('input', this.debouncedSearch);
        this.input.addEventListener('keydown', this.handleKeydown.bind(this));
        this.input.addEventListener('focus', () => {
            if (this.results.length > 0) this.show();
        });
        
        document.addEventListener('click', (e) => {
            if (!this.container.contains(e.target) && e.target !== this.input) {
                this.hide();
            }
        });
    }
    
    debounce(func, wait) {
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
    
    async search() {
        const query = this.input.value.trim();
        
        if (query.length < this.options.minLength) {
            this.hide();
            return;
        }
        
        try {
            // Use SITE_URL defined in header.php
            const apiUrl = SITE_URL + 'api/get_medicines.php?q=' + encodeURIComponent(query);
            
            console.log('Fetching from:', apiUrl);
            
            const response = await fetch(apiUrl);
            console.log('Response status:', response.status);
            
            if (!response.ok) {
                throw new Error(`API returned ${response.status}: ${response.statusText}`);
            }
            
            this.results = await response.json();
            console.log('Results:', this.results);
            
            if (this.results.error) {
                throw new Error(this.results.error);
            }
            
            this.render();
        } catch (error) {
            console.error('Search error:', error);
            this.container.innerHTML = `
                <div class="autocomplete-item no-results">
                    <i class="fas fa-exclamation-circle"></i>
                    <span>Error: ${error.message}</span>
                </div>
            `;
            this.show();
        }
    }
    
    render() {
        if (this.results.length === 0) {
            this.container.innerHTML = `
                <div class="autocomplete-item no-results">
                    <i class="fas fa-search"></i>
                    <span>No medicines found</span>
                </div>
            `;
            this.show();
            return;
        }
        
        this.container.innerHTML = this.results.map((result, index) => `
            <div class="autocomplete-item ${index === this.selectedIndex ? 'selected' : ''}" 
                 data-index="${index}"
                 data-id="${result.id}"
                 data-name="${result.name}"
                 data-price="${result.selling_price}"
                 data-stock="${result.quantity}">
                <div class="autocomplete-item-name">${result.name}</div>
                <div class="autocomplete-item-details">
                    <span class="stock">Stock: ${result.quantity}</span>
                    <span class="price">₵${parseFloat(result.selling_price).toFixed(2)}</span>
                </div>
            </div>
        `).join('');
        
        // Add click handlers
        this.container.querySelectorAll('.autocomplete-item').forEach(item => {
            item.addEventListener('click', (e) => {
                const index = parseInt(item.getAttribute('data-index'));
                this.selectItem(index);
            });
        });
        
        this.show();
    }
    
    show() {
        if (this.results.length > 0) {
            const rect = this.input.getBoundingClientRect();
            this.container.style.top = (rect.bottom + window.scrollY) + 'px';
            this.container.style.left = (rect.left + window.scrollX) + 'px';
            this.container.style.width = rect.width + 'px';
            this.container.style.display = 'block';
        }
    }
    
    hide() {
        this.container.style.display = 'none';
        this.selectedIndex = -1;
    }
    
    handleKeydown(e) {
        switch(e.key) {
            case 'ArrowDown':
                e.preventDefault();
                this.selectedIndex = Math.min(this.selectedIndex + 1, this.results.length - 1);
                this.render();
                break;
                
            case 'ArrowUp':
                e.preventDefault();
                this.selectedIndex = Math.max(this.selectedIndex - 1, -1);
                this.render();
                break;
                
            case 'Enter':
                e.preventDefault();
                if (this.selectedIndex >= 0) {
                    this.selectItem(this.selectedIndex);
                }
                break;
                
            case 'Escape':
                this.hide();
                break;
        }
    }
    
    selectItem(index) {
        if (index >= 0 && index < this.results.length) {
            const item = this.results[index];
            
            // Dispatch custom event
            const event = new CustomEvent('autocomplete-select', {
                detail: item,
                bubbles: true
            });
            this.input.dispatchEvent(event);
            
            // Fill input with selected item name
            this.input.value = item.name;
            
            // Hide dropdown
            this.hide();
        }
    }
}

// Initialize autocomplete on all search inputs
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('input[data-autocomplete]').forEach(input => {
        new Autocomplete(input);
    });
});