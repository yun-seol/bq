<?php
/**
 * Accessibility Enhancement System
 * 
 * Provides comprehensive accessibility features including ARIA labels,
 * keyboard navigation, screen reader support, and WCAG compliance.
 */

class AccessibilityEnhancer {
    private $skipLinks = [];
    private $headings = [];
    private $landmarks = [];
    
    /**
     * Generate skip navigation links
     */
    public function generateSkipLinks() {
        return '
        <div class="skip-links" aria-label="Skip navigation links">
            <a href="#main-content" class="skip-link">Skip to main content</a>
            <a href="#navigation" class="skip-link">Skip to navigation</a>
            <a href="#search" class="skip-link">Skip to search</a>
            <a href="#footer" class="skip-link">Skip to footer</a>
        </div>';
    }
    
    /**
     * Generate accessible navigation structure
     */
    public function generateAccessibleNav($menuItems, $currentPage = '') {
        $html = '<nav class="main-navigation" role="navigation" aria-label="Main navigation">';
        $html .= '<button class="mobile-menu-toggle" aria-expanded="false" aria-controls="mobile-menu" aria-label="Toggle mobile menu">';
        $html .= '<span class="hamburger-icon" aria-hidden="true"></span>';
        $html .= '<span class="visually-hidden">Menu</span>';
        $html .= '</button>';
        
        $html .= '<ul id="mobile-menu" class="nav-menu" role="menubar">';
        
        foreach ($menuItems as $item) {
            $isActive = ($item['url'] === $currentPage);
            $ariaCurrent = $isActive ? 'aria-current="page"' : '';
            $activeClass = $isActive ? 'active' : '';
            
            if (isset($item['submenu']) && count($item['submenu']) > 0) {
                $html .= '<li class="nav-item has-submenu" role="none">';
                $html .= '<button class="nav-link submenu-toggle" role="menuitem" aria-expanded="false" aria-haspopup="true" aria-controls="submenu-' . $item['id'] . '">';
                $html .= $item['text'];
                $html .= '<span class="submenu-arrow" aria-hidden="true">▼</span>';
                $html .= '</button>';
                
                $html .= '<ul id="submenu-' . $item['id'] . '" class="submenu" role="menu" aria-label="' . $item['text'] . ' submenu">';
                foreach ($item['submenu'] as $subitem) {
                    $isSubActive = ($subitem['url'] === $currentPage);
                    $subAriaCurrent = $isSubActive ? 'aria-current="page"' : '';
                    $subActiveClass = $isSubActive ? 'active' : '';
                    
                    $html .= '<li role="none">';
                    $html .= '<a href="' . $subitem['url'] . '" class="nav-link ' . $subActiveClass . '" role="menuitem" ' . $subAriaCurrent . '>';
                    $html .= $subitem['text'];
                    $html .= '</a>';
                    $html .= '</li>';
                }
                $html .= '</ul>';
                $html .= '</li>';
            } else {
                $html .= '<li class="nav-item" role="none">';
                $html .= '<a href="' . $item['url'] . '" class="nav-link ' . $activeClass . '" role="menuitem" ' . $ariaCurrent . '>';
                $html .= $item['text'];
                $html .= '</a>';
                $html .= '</li>';
            }
        }
        
        $html .= '</ul>';
        $html .= '</nav>';
        
        return $html;
    }
    
    /**
     * Generate accessible search form
     */
    public function generateAccessibleSearch() {
        return '
        <div class="search-container" role="search" aria-label="Site search">
            <form class="search-form" method="GET" action="/search.php">
                <div class="search-input-group">
                    <label for="search-input" class="visually-hidden">Search the site</label>
                    <input 
                        type="search" 
                        id="search-input" 
                        name="q" 
                        class="search-input"
                        placeholder="Search plants, programs..."
                        aria-describedby="search-help"
                        autocomplete="off"
                        spellcheck="false">
                    <button type="submit" class="search-button" aria-label="Submit search">
                        <span class="search-icon" aria-hidden="true">🔍</span>
                        <span class="visually-hidden">Search</span>
                    </button>
                </div>
                <div id="search-help" class="search-help visually-hidden">
                    Enter keywords to search for plants, programs, or information
                </div>
            </form>
        </div>';
    }
    
    /**
     * Generate accessible form with comprehensive labels
     */
    public function generateAccessibleForm($formConfig) {
        $html = '<form class="accessible-form" method="' . $formConfig['method'] . '" action="' . $formConfig['action'] . '" novalidate>';
        
        if (isset($formConfig['legend'])) {
            $html .= '<fieldset>';
            $html .= '<legend class="form-legend">' . $formConfig['legend'] . '</legend>';
        }
        
        foreach ($formConfig['fields'] as $field) {
            $html .= $this->generateFormField($field);
        }
        
        if (isset($formConfig['legend'])) {
            $html .= '</fieldset>';
        }
        
        $html .= '<div class="form-actions">';
        foreach ($formConfig['buttons'] as $button) {
            $html .= '<button type="' . $button['type'] . '" class="' . $button['class'] . '"';
            if (isset($button['aria-label'])) {
                $html .= ' aria-label="' . $button['aria-label'] . '"';
            }
            $html .= '>' . $button['text'] . '</button>';
        }
        $html .= '</div>';
        
        $html .= '</form>';
        
        return $html;
    }
    
    /**
     * Generate individual form field with accessibility features
     */
    private function generateFormField($field) {
        $fieldId = $field['name'];
        $required = isset($field['required']) && $field['required'];
        $requiredAttr = $required ? 'required aria-required="true"' : '';
        $requiredIndicator = $required ? '<span class="required-indicator" aria-hidden="true">*</span>' : '';
        
        $html = '<div class="form-field">';
        
        // Label
        $html .= '<label for="' . $fieldId . '" class="form-label">';
        $html .= $field['label'] . $requiredIndicator;
        $html .= '</label>';
        
        // Help text
        if (isset($field['help'])) {
            $helpId = $fieldId . '-help';
            $html .= '<div id="' . $helpId . '" class="field-help">' . $field['help'] . '</div>';
            $ariaDescribedBy = 'aria-describedby="' . $helpId . '"';
        } else {
            $ariaDescribedBy = '';
        }
        
        // Field input
        switch ($field['type']) {
            case 'select':
                $html .= '<select id="' . $fieldId . '" name="' . $field['name'] . '" class="form-select" ' . $requiredAttr . ' ' . $ariaDescribedBy . '>';
                if (isset($field['placeholder'])) {
                    $html .= '<option value="">' . $field['placeholder'] . '</option>';
                }
                foreach ($field['options'] as $value => $text) {
                    $selected = (isset($field['value']) && $field['value'] === $value) ? 'selected' : '';
                    $html .= '<option value="' . $value . '" ' . $selected . '>' . $text . '</option>';
                }
                $html .= '</select>';
                break;
                
            case 'textarea':
                $html .= '<textarea id="' . $fieldId . '" name="' . $field['name'] . '" class="form-textarea" ' . $requiredAttr . ' ' . $ariaDescribedBy;
                if (isset($field['rows'])) $html .= ' rows="' . $field['rows'] . '"';
                if (isset($field['placeholder'])) $html .= ' placeholder="' . $field['placeholder'] . '"';
                $html .= '>';
                $html .= isset($field['value']) ? htmlspecialchars($field['value']) : '';
                $html .= '</textarea>';
                break;
                
            case 'checkbox':
                $html .= '<div class="checkbox-group" role="group" aria-labelledby="' . $fieldId . '-group-label">';
                $html .= '<span id="' . $fieldId . '-group-label" class="checkbox-group-label">' . $field['label'] . '</span>';
                foreach ($field['options'] as $value => $text) {
                    $checkboxId = $fieldId . '-' . $value;
                    $checked = (isset($field['value']) && in_array($value, $field['value'])) ? 'checked' : '';
                    $html .= '<label for="' . $checkboxId . '" class="checkbox-label">';
                    $html .= '<input type="checkbox" id="' . $checkboxId . '" name="' . $field['name'] . '[]" value="' . $value . '" ' . $checked . '>';
                    $html .= '<span class="checkbox-text">' . $text . '</span>';
                    $html .= '</label>';
                }
                $html .= '</div>';
                break;
                
            case 'radio':
                $html .= '<div class="radio-group" role="radiogroup" aria-labelledby="' . $fieldId . '-group-label" ' . $requiredAttr . '>';
                $html .= '<span id="' . $fieldId . '-group-label" class="radio-group-label">' . $field['label'] . '</span>';
                foreach ($field['options'] as $value => $text) {
                    $radioId = $fieldId . '-' . $value;
                    $checked = (isset($field['value']) && $field['value'] === $value) ? 'checked' : '';
                    $html .= '<label for="' . $radioId . '" class="radio-label">';
                    $html .= '<input type="radio" id="' . $radioId . '" name="' . $field['name'] . '" value="' . $value . '" ' . $checked . '>';
                    $html .= '<span class="radio-text">' . $text . '</span>';
                    $html .= '</label>';
                }
                $html .= '</div>';
                break;
                
            default:
                $html .= '<input type="' . $field['type'] . '" id="' . $fieldId . '" name="' . $field['name'] . '" class="form-input" ' . $requiredAttr . ' ' . $ariaDescribedBy;
                if (isset($field['placeholder'])) $html .= ' placeholder="' . $field['placeholder'] . '"';
                if (isset($field['value'])) $html .= ' value="' . htmlspecialchars($field['value']) . '"';
                if (isset($field['maxlength'])) $html .= ' maxlength="' . $field['maxlength'] . '"';
                if (isset($field['pattern'])) $html .= ' pattern="' . $field['pattern'] . '"';
                $html .= '>';
                break;
        }
        
        // Error message container
        $html .= '<div id="' . $fieldId . '-error" class="field-error" role="alert" aria-live="polite"></div>';
        
        $html .= '</div>';
        
        return $html;
    }
    
    /**
     * Generate accessible data table
     */
    public function generateAccessibleTable($tableConfig) {
        $html = '<div class="table-wrapper" role="region" aria-labelledby="table-caption" tabindex="0">';
        $html .= '<table class="accessible-table">';
        
        if (isset($tableConfig['caption'])) {
            $html .= '<caption id="table-caption">' . $tableConfig['caption'] . '</caption>';
        }
        
        // Headers
        $html .= '<thead>';
        $html .= '<tr>';
        foreach ($tableConfig['headers'] as $index => $header) {
            $scope = isset($header['scope']) ? $header['scope'] : 'col';
            $sortable = isset($header['sortable']) && $header['sortable'];
            
            $html .= '<th scope="' . $scope . '"';
            if ($sortable) {
                $html .= ' role="columnheader" tabindex="0" aria-sort="none"';
                $html .= ' class="sortable-header"';
            }
            $html .= '>';
            $html .= $header['text'];
            if ($sortable) {
                $html .= '<span class="sort-indicator" aria-hidden="true"></span>';
            }
            $html .= '</th>';
        }
        $html .= '</tr>';
        $html .= '</thead>';
        
        // Body
        $html .= '<tbody>';
        foreach ($tableConfig['rows'] as $rowIndex => $row) {
            $html .= '<tr>';
            foreach ($row as $cellIndex => $cell) {
                $isHeader = (isset($tableConfig['row_headers']) && $cellIndex === 0);
                $tag = $isHeader ? 'th' : 'td';
                $scope = $isHeader ? ' scope="row"' : '';
                
                $html .= '<' . $tag . $scope . '>';
                $html .= $cell;
                $html .= '</' . $tag . '>';
            }
            $html .= '</tr>';
        }
        $html .= '</tbody>';
        
        $html .= '</table>';
        $html .= '</div>';
        
        return $html;
    }
    
    /**
     * Generate accessible pagination
     */
    public function generateAccessiblePagination($currentPage, $totalPages, $baseUrl = '') {
        if ($totalPages <= 1) return '';
        
        $html = '<nav class="pagination-nav" role="navigation" aria-label="Pagination navigation">';
        $html .= '<ul class="pagination-list">';
        
        // Previous link
        if ($currentPage > 1) {
            $prevUrl = $baseUrl . '?page=' . ($currentPage - 1);
            $html .= '<li>';
            $html .= '<a href="' . $prevUrl . '" class="pagination-link pagination-prev" aria-label="Go to previous page">';
            $html .= '<span aria-hidden="true">‹</span> Previous';
            $html .= '</a>';
            $html .= '</li>';
        }
        
        // Page numbers
        $startPage = max(1, $currentPage - 2);
        $endPage = min($totalPages, $currentPage + 2);
        
        if ($startPage > 1) {
            $html .= '<li><a href="' . $baseUrl . '?page=1" class="pagination-link" aria-label="Go to page 1">1</a></li>';
            if ($startPage > 2) {
                $html .= '<li><span class="pagination-ellipsis" aria-hidden="true">...</span></li>';
            }
        }
        
        for ($i = $startPage; $i <= $endPage; $i++) {
            $isCurrent = ($i === $currentPage);
            $url = $baseUrl . '?page=' . $i;
            
            $html .= '<li>';
            if ($isCurrent) {
                $html .= '<span class="pagination-link pagination-current" aria-current="page" aria-label="Current page, page ' . $i . '">' . $i . '</span>';
            } else {
                $html .= '<a href="' . $url . '" class="pagination-link" aria-label="Go to page ' . $i . '">' . $i . '</a>';
            }
            $html .= '</li>';
        }
        
        if ($endPage < $totalPages) {
            if ($endPage < $totalPages - 1) {
                $html .= '<li><span class="pagination-ellipsis" aria-hidden="true">...</span></li>';
            }
            $html .= '<li><a href="' . $baseUrl . '?page=' . $totalPages . '" class="pagination-link" aria-label="Go to page ' . $totalPages . '">' . $totalPages . '</a></li>';
        }
        
        // Next link
        if ($currentPage < $totalPages) {
            $nextUrl = $baseUrl . '?page=' . ($currentPage + 1);
            $html .= '<li>';
            $html .= '<a href="' . $nextUrl . '" class="pagination-link pagination-next" aria-label="Go to next page">';
            $html .= 'Next <span aria-hidden="true">›</span>';
            $html .= '</a>';
            $html .= '</li>';
        }
        
        $html .= '</ul>';
        $html .= '</nav>';
        
        return $html;
    }
    
    /**
     * Get accessibility CSS
     */
    public function getAccessibilityCSS() {
        return '
/* Skip Links */
.skip-links {
    position: absolute;
    top: 0;
    left: 0;
    z-index: 10000;
}

.skip-link {
    position: absolute;
    left: -10000px;
    top: auto;
    width: 1px;
    height: 1px;
    overflow: hidden;
    background: #000;
    color: #fff;
    padding: 8px 16px;
    text-decoration: none;
    border-radius: 0 0 4px 4px;
    font-weight: bold;
    transition: all 0.3s ease;
}

.skip-link:focus {
    position: static;
    width: auto;
    height: auto;
    left: auto;
    top: auto;
}

/* Visually Hidden */
.visually-hidden {
    position: absolute !important;
    width: 1px !important;
    height: 1px !important;
    padding: 0 !important;
    margin: -1px !important;
    overflow: hidden !important;
    clip: rect(0, 0, 0, 0) !important;
    white-space: nowrap !important;
    border: 0 !important;
}

/* Focus Indicators */
*:focus {
    outline: 2px solid var(--primary-color);
    outline-offset: 2px;
}

button:focus,
input:focus,
select:focus,
textarea:focus,
a:focus {
    outline: 2px solid var(--primary-color);
    outline-offset: 2px;
    box-shadow: 0 0 0 4px rgba(44, 92, 62, 0.2);
}

/* High Contrast Mode Support */
@media (prefers-contrast: high) {
    :root {
        --text-color: #000;
        --bg-color: #fff;
        --border-color: #000;
    }
}

/* Reduced Motion */
@media (prefers-reduced-motion: reduce) {
    *,
    *::before,
    *::after {
        animation-duration: 0.01ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: 0.01ms !important;
        scroll-behavior: auto !important;
    }
}

/* Required Field Indicator */
.required-indicator {
    color: #d32f2f;
    font-weight: bold;
    margin-left: 4px;
}

/* Form Error States */
.form-field.has-error .form-input,
.form-field.has-error .form-select,
.form-field.has-error .form-textarea {
    border-color: #d32f2f;
    background-color: #fff5f5;
}

.field-error {
    color: #d32f2f;
    font-size: 14px;
    margin-top: 4px;
    display: none;
}

.field-error:not(:empty) {
    display: block;
}

/* Loading States */
[aria-busy="true"] {
    cursor: progress;
}

.loading-spinner {
    display: inline-block;
    width: 20px;
    height: 20px;
    border: 2px solid #f3f3f3;
    border-top: 2px solid var(--primary-color);
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Screen Reader Text */
.sr-only {
    position: absolute;
    width: 1px;
    height: 1px;
    padding: 0;
    margin: -1px;
    overflow: hidden;
    clip: rect(0, 0, 0, 0);
    white-space: nowrap;
    border-radius: 0;
}

/* Table Accessibility */
.table-wrapper {
    overflow-x: auto;
    margin: 16px 0;
}

.table-wrapper:focus {
    outline: 2px solid var(--primary-color);
    outline-offset: 2px;
}

.sortable-header {
    cursor: pointer;
    user-select: none;
}

.sortable-header:hover {
    background-color: var(--bg-light);
}

.sort-indicator::after {
    content: "↕";
    margin-left: 4px;
    opacity: 0.5;
}

.sortable-header[aria-sort="ascending"] .sort-indicator::after {
    content: "↑";
    opacity: 1;
}

.sortable-header[aria-sort="descending"] .sort-indicator::after {
    content: "↓";
    opacity: 1;
}

/* Color Contrast Compliance */
:root {
    --text-color: #212529;
    --text-light: #6c757d;
    --bg-light: #f8f9fa;
    --border-color: #dee2e6;
    --primary-color: #2c5c3e;
    --success-color: #28a745;
    --error-color: #dc3545;
    --warning-color: #ffc107;
    --info-color: #17a2b8;
}

/* Ensure minimum 4.5:1 contrast ratio for normal text */
.text-muted {
    color: #6c757d; /* 4.5:1 contrast on white */
}

/* Ensure minimum 3:1 contrast ratio for large text */
.text-large {
    font-size: 18px;
    font-weight: bold;
}

/* Mobile Accessibility */
@media (max-width: 768px) {
    /* Increase touch targets to minimum 44px */
    button,
    .btn,
    input[type="button"],
    input[type="submit"],
    .pagination-link,
    .nav-link {
        min-height: 44px;
        min-width: 44px;
        padding: 12px 16px;
    }
    
    /* Ensure readable font sizes */
    body {
        font-size: 16px;
    }
    
    .small-text {
        font-size: 14px;
    }
}
';
    }
    
    /**
     * Get keyboard navigation JavaScript
     */
    public function getKeyboardNavigationJS() {
        return '
// Keyboard Navigation Enhancement
class KeyboardNavigation {
    constructor() {
        this.init();
    }
    
    init() {
        this.setupDropdownNavigation();
        this.setupModalNavigation();
        this.setupTabNavigation();
        this.setupSkipLinks();
        this.trapFocus();
    }
    
    setupDropdownNavigation() {
        const dropdowns = document.querySelectorAll(".has-submenu");
        
        dropdowns.forEach(dropdown => {
            const toggle = dropdown.querySelector(".submenu-toggle");
            const submenu = dropdown.querySelector(".submenu");
            
            if (toggle && submenu) {
                toggle.addEventListener("keydown", (e) => {
                    switch(e.key) {
                        case "Enter":
                        case " ":
                            e.preventDefault();
                            this.toggleSubmenu(toggle, submenu);
                            break;
                        case "ArrowDown":
                            e.preventDefault();
                            this.openSubmenu(toggle, submenu);
                            this.focusFirstMenuItem(submenu);
                            break;
                        case "Escape":
                            this.closeSubmenu(toggle, submenu);
                            break;
                    }
                });
                
                submenu.addEventListener("keydown", (e) => {
                    const menuItems = submenu.querySelectorAll("a, button");
                    const currentIndex = Array.from(menuItems).indexOf(e.target);
                    
                    switch(e.key) {
                        case "ArrowDown":
                            e.preventDefault();
                            const nextIndex = (currentIndex + 1) % menuItems.length;
                            menuItems[nextIndex].focus();
                            break;
                        case "ArrowUp":
                            e.preventDefault();
                            const prevIndex = (currentIndex - 1 + menuItems.length) % menuItems.length;
                            menuItems[prevIndex].focus();
                            break;
                        case "Escape":
                            e.preventDefault();
                            this.closeSubmenu(toggle, submenu);
                            toggle.focus();
                            break;
                    }
                });
            }
        });
    }
    
    toggleSubmenu(toggle, submenu) {
        const isExpanded = toggle.getAttribute("aria-expanded") === "true";
        if (isExpanded) {
            this.closeSubmenu(toggle, submenu);
        } else {
            this.openSubmenu(toggle, submenu);
        }
    }
    
    openSubmenu(toggle, submenu) {
        toggle.setAttribute("aria-expanded", "true");
        submenu.classList.add("open");
    }
    
    closeSubmenu(toggle, submenu) {
        toggle.setAttribute("aria-expanded", "false");
        submenu.classList.remove("open");
    }
    
    focusFirstMenuItem(submenu) {
        const firstItem = submenu.querySelector("a, button");
        if (firstItem) firstItem.focus();
    }
    
    setupModalNavigation() {
        const modals = document.querySelectorAll(".modal, .lightbox");
        
        modals.forEach(modal => {
            modal.addEventListener("keydown", (e) => {
                if (e.key === "Escape") {
                    this.closeModal(modal);
                }
                
                if (e.key === "Tab") {
                    this.trapFocusInModal(e, modal);
                }
            });
        });
    }
    
    trapFocusInModal(e, modal) {
        const focusableElements = modal.querySelectorAll(
            "a[href], button:not([disabled]), textarea:not([disabled]), input[type=\\"text\\"]:not([disabled]), input[type=\\"radio\\"]:not([disabled]), input[type=\\"checkbox\\"]:not([disabled]), select:not([disabled])"
        );
        
        const firstElement = focusableElements[0];
        const lastElement = focusableElements[focusableElements.length - 1];
        
        if (e.shiftKey) {
            if (document.activeElement === firstElement) {
                e.preventDefault();
                lastElement.focus();
            }
        } else {
            if (document.activeElement === lastElement) {
                e.preventDefault();
                firstElement.focus();
            }
        }
    }
    
    setupTabNavigation() {
        const tabLists = document.querySelectorAll("[role=\\"tablist\\"]");
        
        tabLists.forEach(tabList => {
            const tabs = tabList.querySelectorAll("[role=\\"tab\\"]");
            
            tabs.forEach((tab, index) => {
                tab.addEventListener("keydown", (e) => {
                    switch(e.key) {
                        case "ArrowLeft":
                            e.preventDefault();
                            this.focusPreviousTab(tabs, index);
                            break;
                        case "ArrowRight":
                            e.preventDefault();
                            this.focusNextTab(tabs, index);
                            break;
                        case "Home":
                            e.preventDefault();
                            tabs[0].focus();
                            break;
                        case "End":
                            e.preventDefault();
                            tabs[tabs.length - 1].focus();
                            break;
                    }
                });
            });
        });
    }
    
    focusPreviousTab(tabs, currentIndex) {
        const prevIndex = (currentIndex - 1 + tabs.length) % tabs.length;
        tabs[prevIndex].focus();
        tabs[prevIndex].click();
    }
    
    focusNextTab(tabs, currentIndex) {
        const nextIndex = (currentIndex + 1) % tabs.length;
        tabs[nextIndex].focus();
        tabs[nextIndex].click();
    }
    
    setupSkipLinks() {
        const skipLinks = document.querySelectorAll(".skip-link");
        
        skipLinks.forEach(link => {
            link.addEventListener("click", (e) => {
                e.preventDefault();
                const targetId = link.getAttribute("href").substring(1);
                const target = document.getElementById(targetId);
                
                if (target) {
                    target.setAttribute("tabindex", "-1");
                    target.focus();
                    target.scrollIntoView({ behavior: "smooth" });
                }
            });
        });
    }
    
    closeModal(modal) {
        const closeButton = modal.querySelector(".modal-close, .lightbox-close");
        if (closeButton) {
            closeButton.click();
        } else {
            modal.style.display = "none";
            modal.setAttribute("aria-hidden", "true");
        }
    }
}

// Screen Reader Announcements
class ScreenReaderAnnouncer {
    constructor() {
        this.announcer = this.createAnnouncer();
    }
    
    createAnnouncer() {
        const announcer = document.createElement("div");
        announcer.setAttribute("aria-live", "polite");
        announcer.setAttribute("aria-atomic", "true");
        announcer.className = "sr-announcer visually-hidden";
        document.body.appendChild(announcer);
        return announcer;
    }
    
    announce(message, priority = "polite") {
        this.announcer.setAttribute("aria-live", priority);
        this.announcer.textContent = message;
        
        // Clear after announcement
        setTimeout(() => {
            this.announcer.textContent = "";
        }, 1000);
    }
}

// Initialize accessibility features
document.addEventListener("DOMContentLoaded", () => {
    window.keyboardNav = new KeyboardNavigation();
    window.screenReader = new ScreenReaderAnnouncer();
    
    // Announce page loads
    const pageTitle = document.title;
    if (pageTitle) {
        setTimeout(() => {
            window.screenReader.announce(`Page loaded: ${pageTitle}`);
        }, 1000);
    }
    
    // Announce form errors
    document.addEventListener("submit", (e) => {
        const form = e.target;
        const errors = form.querySelectorAll(".field-error:not(:empty)");
        
        if (errors.length > 0) {
            window.screenReader.announce(
                `Form submission failed. Please correct ${errors.length} error${errors.length > 1 ? "s" : ""}.`,
                "assertive"
            );
        }
    });
    
    // Announce AJAX updates
    const observer = new MutationObserver((mutations) => {
        mutations.forEach((mutation) => {
            if (mutation.type === "childList") {
                const newContent = mutation.target.querySelector("[aria-live]");
                if (newContent && newContent.textContent.trim()) {
                    // Content will be announced automatically due to aria-live
                }
            }
        });
    });
    
    observer.observe(document.body, {
        childList: true,
        subtree: true
    });
});
';
    }
}
?>