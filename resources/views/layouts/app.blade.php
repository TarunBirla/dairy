@php
    $activeThemeMode = auth()->check() ? auth()->user()->resolvedThemeMode() : 'light';
@endphp
<!DOCTYPE html>
<html lang="en" class="{{ $activeThemeMode === 'dark' ? 'dark' : '' }}" data-theme="{{ $activeThemeMode }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" id="sdThemeColorMeta" content="{{ $activeThemeMode === 'dark' ? '#0f172a' : '#002e79' }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="SmartDairyWala">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('icons/icon-192x192.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('icons/apple-touch-icon.png') }}">
    <title>@yield('title', 'SmartDairyWala') | {{ \App\Models\SystemSetting::get('dairy_name', 'SmartDairyWala') }}</title>
    
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ["'Plus Jakarta Sans'", "sans-serif"],
                    },
                    fontWeight: {
                        extrabold: '700',
                        black: '700',
                    },
                    colors: {
                        brand: {
                            50:  '#eef4ff',
                            100: '#dbe8ff',
                            200: '#b8d0ff',
                            500: '#002e79',
                            600: '#002765',
                            700: '#001f52',
                            800: '#00183f',
                        },
                        emerald: {
                            50:  '#eef4ff',
                            100: '#dbe8ff',
                            200: '#b8d0ff',
                            300: '#8ab4f8',
                            400: '#4285f4',
                            500: '#002e79',
                            600: '#002765',
                            700: '#001f52',
                            800: '#00183f',
                            900: '#00112c',
                            950: '#000b1e',
                        }
                    }
                }
            }
        }
    </script>
    
    <!-- jQuery, Select2 & Flatpickr (DD/MM/YY) -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css" rel="stylesheet" />
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

    <!-- Alpine.js & Lucide Icons -->
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        * {
            font-family: 'Plus Jakarta Sans', sans-serif !important;
        }
        .font-black, .font-extrabold {
            font-weight: 700 !important;
        }
        [x-cloak] { display: none !important; }
        .sidebar-scroll::-webkit-scrollbar { width: 4px; }
        .sidebar-scroll::-webkit-scrollbar-thumb { background-color: #e2e8f0; border-radius: 4px; }

        /* Select2 Custom Theme matching Plus Jakarta Sans and Tailwind */
        .select2-container {
            min-width: 110px;
            max-width: 100%;
        }
        .select2-container:not(.select2-container--open) {
            width: 100% !important;
        }
        .select2-container .select2-selection--single {
            min-height: 36px !important;
            height: auto !important;
            padding: 4px 28px 4px 10px !important;
            font-size: 12px !important;
            font-family: 'Plus Jakarta Sans', sans-serif !important;
            border: 1px solid #e2e8f0 !important;
            border-radius: 0.65rem !important;
            background-color: #ffffff !important;
            display: flex !important;
            align-items: center !important;
            transition: all 0.15s ease-in-out !important;
        }
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 100% !important;
            right: 8px !important;
            top: 0 !important;
        }
        .flatpickr-calendar {
            z-index: 999999 !important;
            font-family: 'Plus Jakarta Sans', sans-serif !important;
        }
        #collection-entry-section .select2-selection--single {
            height: 32px !important;
            padding: 2px 8px !important;
            font-size: 12px !important;
            border-radius: 0.5rem !important;
        }
        #collection-entry-section .select2-selection--single .select2-selection__rendered {
            line-height: 26px !important;
            padding-left: 0 !important;
            font-size: 12px !important;
        }
        #collection-entry-section .select2-selection--single .select2-selection__arrow {
            height: 30px !important;
            right: 6px !important;
        }
        .select2-container--default .select2-selection--single .select2-selection__rendered {
            color: #1e293b !important;
            line-height: 28px !important;
            padding-left: 0 !important;
            font-weight: 500 !important;
        }
        .select2-container--default .select2-selection--single .select2-selection__placeholder {
            color: #94a3b8 !important;
        }
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 40px !important;
            right: 10px !important;
        }
        .select2-container--default.select2-container--focus .select2-selection--single,
        .select2-container--default.select2-container--open .select2-selection--single {
            border-color: #059669 !important;
            box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.2) !important;
            outline: none !important;
        }
        .select2-dropdown {
            border: 1px solid #e2e8f0 !important;
            border-radius: 0.75rem !important;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.05) !important;
            overflow: hidden !important;
            font-family: 'Plus Jakarta Sans', sans-serif !important;
            font-size: 12px !important;
            background-color: #ffffff !important;
            z-index: 999999 !important;
        }
        .select2-results {
            max-height: 250px !important;
            overflow-y: auto !important;
        }
        .select2-results__options {
            max-height: 250px !important;
            overflow-y: auto !important;
        }
        .select2-container--open {
            z-index: 999999 !important;
        }
        .select2-search--dropdown {
            padding: 8px !important;
        }
        .select2-search--dropdown .select2-search__field {
            border: 1px solid #e2e8f0 !important;
            border-radius: 0.5rem !important;
            padding: 6px 10px !important;
            font-size: 12px !important;
            font-family: inherit !important;
            outline: none !important;
        }
        .select2-search--dropdown .select2-search__field:focus {
            border-color: #059669 !important;
        }
        .select2-results__option {
            padding: 8px 12px !important;
            font-size: 12px !important;
            color: #334155 !important;
        }
        .select2-container--default .select2-results__option--highlighted[aria-selected] {
            background-color: #059669 !important;
            color: #ffffff !important;
        }
        .select2-container--default .select2-results__option[aria-selected=true] {
            background-color: #ecfdf5 !important;
            color: #047857 !important;
            font-weight: 600 !important;
        }

        /* Smart Sidebar Collapse & Expand (Desktop >= 1024px) */
        @media (min-width: 1024px) {
            #app-sidebar {
                width: 16rem; /* 256px expanded */
                transition: width 200ms cubic-bezier(0.4, 0, 0.2, 1), transform 200ms cubic-bezier(0.4, 0, 0.2, 1), box-shadow 200ms ease;
            }
            #app-main-content {
                padding-left: 16rem; /* 256px expanded */
                transition: padding-left 200ms cubic-bezier(0.4, 0, 0.2, 1);
            }
            #app-sidebar nav#sidebarNav a,
            #app-sidebar nav#sidebarNav button {
                white-space: nowrap;
                overflow: hidden;
            }
            #app-sidebar nav#sidebarNav svg,
            #app-sidebar nav#sidebarNav i[data-lucide] {
                flex-shrink: 0;
            }

            /* Collapsed & Not Hovered State (72px = 4.5rem) */
            html.sidebar-collapsed:not(.sidebar-hovered) #app-sidebar {
                width: 4.5rem !important;
            }
            html.sidebar-collapsed:not(.sidebar-hovered) #app-main-content {
                padding-left: 4.5rem !important;
            }
            html.sidebar-collapsed:not(.sidebar-hovered) #app-sidebar .sidebar-brand-link,
            html.sidebar-collapsed:not(.sidebar-hovered) #app-sidebar .sidebar-ext-link {
                display: none !important;
            }
            html.sidebar-collapsed:not(.sidebar-hovered) #app-sidebar .sidebar-header {
                justify-content: center !important;
                padding-left: 0.5rem !important;
                padding-right: 0.5rem !important;
            }
            html.sidebar-collapsed:not(.sidebar-hovered) #app-sidebar .sidebar-search-container {
                padding-left: 0.75rem !important;
                padding-right: 0.75rem !important;
            }
            html.sidebar-collapsed:not(.sidebar-hovered) #app-sidebar #sidebarSearch {
                padding-left: 0 !important;
                padding-right: 0 !important;
                color: transparent !important;
                cursor: pointer;
            }
            html.sidebar-collapsed:not(.sidebar-hovered) #app-sidebar #sidebarSearch::placeholder {
                color: transparent !important;
            }
            html.sidebar-collapsed:not(.sidebar-hovered) #app-sidebar .sidebar-search-icon {
                left: 50% !important;
                transform: translateX(-50%) !important;
            }
            html.sidebar-collapsed:not(.sidebar-hovered) #app-sidebar #sidebarNav {
                padding-left: 0.625rem !important;
                padding-right: 0.625rem !important;
            }
            html.sidebar-collapsed:not(.sidebar-hovered) #app-sidebar .menu-group > p {
                display: none !important;
            }
            html.sidebar-collapsed:not(.sidebar-hovered) #app-sidebar .menu-group + .menu-group {
                border-top: 1px solid #f1f5f9;
                padding-top: 0.5rem;
                margin-top: 0.5rem !important;
            }
            html.sidebar-collapsed:not(.sidebar-hovered) #app-sidebar #sidebarNav .menu-group a,
            html.sidebar-collapsed:not(.sidebar-hovered) #app-sidebar #sidebarNav .menu-group button {
                justify-content: center !important;
                padding-left: 0.5rem !important;
                padding-right: 0.5rem !important;
            }
            html.sidebar-collapsed:not(.sidebar-hovered) #app-sidebar #sidebarNav .menu-group a > span,
            html.sidebar-collapsed:not(.sidebar-hovered) #app-sidebar #sidebarNav .menu-group button > div > span,
            html.sidebar-collapsed:not(.sidebar-hovered) #app-sidebar #sidebarNav .menu-group button > svg,
            html.sidebar-collapsed:not(.sidebar-hovered) #app-sidebar #sidebarNav .menu-group button > i[data-lucide="chevron-down"] {
                display: none !important;
            }
            html.sidebar-collapsed:not(.sidebar-hovered) #app-sidebar #sidebarNav .menu-group [x-data] > div[x-show] {
                display: none !important;
            }
            html.sidebar-collapsed:not(.sidebar-hovered) #app-sidebar .sidebar-user-details,
            html.sidebar-collapsed:not(.sidebar-hovered) #app-sidebar .sidebar-logout-form {
                display: none !important;
            }
            html.sidebar-collapsed:not(.sidebar-hovered) #app-sidebar .sidebar-user-footer > div {
                justify-content: center !important;
            }
        }

        /* Universal Table Column Sorting (ASC / DESC) */
        th.sd-sortable-th {
            cursor: pointer !important;
            user-select: none !important;
            transition: color 0.15s ease, background-color 0.15s ease;
        }
        th.sd-sortable-th:hover {
            color: #002e79 !important;
            background-color: rgba(0, 46, 121, 0.04) !important;
        }
        th.sd-sortable-th[data-sort-dir="asc"],
        th.sd-sortable-th[data-sort-dir="desc"] {
            color: #002e79 !important;
            background-color: rgba(0, 46, 121, 0.06) !important;
        }
        .sd-sort-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-left: 4px;
            font-size: 10px;
            line-height: 1;
            opacity: 0.45;
            vertical-align: middle;
            transition: opacity 0.15s ease, transform 0.15s ease, color 0.15s ease;
        }
        th.sd-sortable-th:hover .sd-sort-icon {
            opacity: 0.85;
            color: #002e79;
        }
        th.sd-sortable-th[data-sort-dir="asc"] .sd-sort-icon,
        th.sd-sortable-th[data-sort-dir="desc"] .sd-sort-icon {
            opacity: 1;
            color: #002e79;
            font-weight: 700;
        }

        /* ============================================================== */
        /* GLOBAL DARK MODE THEME (Applies across ALL role panels)        */
        /* ============================================================== */
        html.dark {
            color-scheme: dark;
        }
        html.dark body,
        html.dark #app-main-content,
        html.dark .bg-\[\#F8FAFC\],
        html.dark .bg-\[\#f0f4f9\] {
            background-color: #0b1120 !important;
            color: #e2e8f0 !important;
        }
        html.dark aside#app-sidebar,
        html.dark header,
        html.dark .bg-white,
        html.dark .bg-white\/90 {
            background-color: #111827 !important;
            border-color: #1f2937 !important;
        }
        html.dark header {
            background-color: rgba(17, 24, 39, 0.94) !important;
        }
        html.dark .sidebar-user-footer {
            background-color: #0f172a !important;
            border-color: #1f2937 !important;
        }
        html.dark .sidebar-scroll::-webkit-scrollbar-thumb {
            background-color: #334155 !important;
        }
        html.dark .bg-slate-50,
        html.dark .bg-slate-50\/50,
        html.dark .bg-slate-50\/70,
        html.dark .bg-slate-50\/80,
        html.dark .bg-gray-50 {
            background-color: #1e293b !important;
        }
        html.dark .bg-slate-100,
        html.dark .bg-slate-200,
        html.dark .bg-gray-100 {
            background-color: #1f2937 !important;
        }
        html.dark .border-slate-100,
        html.dark .border-slate-200,
        html.dark .border-slate-200\/80,
        html.dark .border-slate-200\/90,
        html.dark .border-slate-300,
        html.dark .border-gray-200 {
            border-color: #334155 !important;
        }
        html.dark .divide-slate-100 > :not([hidden]) ~ :not([hidden]),
        html.dark .divide-slate-200 > :not([hidden]) ~ :not([hidden]) {
            border-color: #1f2937 !important;
        }
        html.dark .text-slate-900,
        html.dark .text-slate-800,
        html.dark .text-gray-900,
        html.dark .text-gray-800 {
            color: #f1f5f9 !important;
        }
        html.dark .text-slate-700,
        html.dark .text-gray-700 {
            color: #cbd5e1 !important;
        }
        html.dark .text-slate-600,
        html.dark .text-slate-500,
        html.dark .text-slate-400,
        html.dark .text-gray-600,
        html.dark .text-gray-500 {
            color: #94a3b8 !important;
        }
        html.dark .text-\[\#002e79\],
        html.dark .text-blue-700,
        html.dark .text-blue-800,
        html.dark .text-blue-900 {
            color: #93c5fd !important;
        }
        html.dark .bg-\[\#eef4ff\],
        html.dark .bg-blue-50,
        html.dark .bg-blue-50\/70,
        html.dark .bg-sky-50,
        html.dark .bg-emerald-50,
        html.dark .bg-emerald-50\/70,
        html.dark .bg-emerald-50\/80,
        html.dark .bg-emerald-100 {
            background-color: rgba(30, 58, 138, 0.35) !important;
            border-color: rgba(59, 130, 246, 0.35) !important;
        }
        html.dark .text-emerald-700,
        html.dark .text-emerald-800,
        html.dark .text-sky-900 {
            color: #93c5fd !important;
        }
        html.dark .bg-amber-50,
        html.dark .bg-amber-50\/30,
        html.dark .bg-amber-50\/40,
        html.dark .bg-amber-100 {
            background-color: rgba(120, 53, 15, 0.38) !important;
            border-color: rgba(245, 158, 11, 0.35) !important;
        }
        html.dark .text-amber-800,
        html.dark .text-amber-900 {
            color: #fcd34d !important;
        }
        html.dark .bg-rose-50,
        html.dark .bg-rose-100 {
            background-color: rgba(136, 19, 55, 0.38) !important;
            border-color: rgba(244, 63, 94, 0.35) !important;
        }
        html.dark .text-rose-700,
        html.dark .text-rose-800 {
            color: #fda4af !important;
        }
        html.dark .bg-purple-50,
        html.dark .bg-purple-50\/70,
        html.dark .bg-purple-100,
        html.dark .bg-indigo-50,
        html.dark .bg-indigo-100 {
            background-color: rgba(88, 28, 135, 0.35) !important;
            border-color: rgba(168, 85, 247, 0.35) !important;
        }
        html.dark .text-purple-700,
        html.dark .text-purple-800,
        html.dark .text-purple-900,
        html.dark .text-indigo-700,
        html.dark .text-indigo-800 {
            color: #d8b4fe !important;
        }
        html.dark .bg-gradient-to-r .bg-white,
        html.dark .bg-gradient-to-r .text-white {
            color: #ffffff !important;
        }
        html.dark .bg-emerald-600,
        html.dark .bg-blue-600,
        html.dark .bg-blue-700,
        html.dark .bg-purple-600,
        html.dark .bg-rose-600,
        html.dark .bg-\[\#002e79\],
        html.dark .bg-slate-800,
        html.dark .bg-slate-900 {
            color: #ffffff !important;
        }
        html.dark tbody tr:hover,
        html.dark .hover\:bg-slate-50:hover,
        html.dark .hover\:bg-slate-50\/70:hover,
        html.dark .hover\:bg-slate-50\/80:hover,
        html.dark .hover\:bg-slate-100:hover {
            background-color: #1e293b !important;
        }
        html.dark th.sd-sortable-th:hover,
        html.dark th.sd-sortable-th[data-sort-dir="asc"],
        html.dark th.sd-sortable-th[data-sort-dir="desc"] {
            color: #93c5fd !important;
            background-color: rgba(59, 130, 246, 0.14) !important;
        }
        html.dark th.sd-sortable-th[data-sort-dir="asc"] .sd-sort-icon,
        html.dark th.sd-sortable-th[data-sort-dir="desc"] .sd-sort-icon {
            color: #93c5fd !important;
        }
        html.dark input:not([type="checkbox"]):not([type="radio"]):not([type="submit"]):not([type="button"]):not([type="file"]),
        html.dark select,
        html.dark textarea {
            background-color: #0f172a !important;
            color: #f8fafc !important;
            border-color: #334155 !important;
        }
        html.dark input::placeholder,
        html.dark textarea::placeholder {
            color: #64748b !important;
        }
        /* Select2 & Flatpickr Dark Mode */
        html.dark .select2-container .select2-selection--single,
        html.dark .select2-dropdown,
        html.dark .select2-search--dropdown .select2-search__field {
            background-color: #0f172a !important;
            border-color: #334155 !important;
            color: #f1f5f9 !important;
        }
        html.dark .select2-container--default .select2-selection--single .select2-selection__rendered {
            color: #f1f5f9 !important;
        }
        html.dark .select2-results__option {
            color: #cbd5e1 !important;
        }
        html.dark .select2-container--default .select2-results__option[aria-selected=true] {
            background-color: rgba(30, 58, 138, 0.55) !important;
            color: #93c5fd !important;
        }
        html.dark .flatpickr-calendar {
            background: #111827 !important;
            border-color: #334155 !important;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.5) !important;
        }
        html.dark .flatpickr-months .flatpickr-month,
        html.dark .flatpickr-current-month .flatpickr-monthDropdown-months,
        html.dark .flatpickr-weekdays,
        html.dark span.flatpickr-weekday {
            background: #111827 !important;
            color: #e2e8f0 !important;
            fill: #e2e8f0 !important;
        }
        html.dark .flatpickr-day {
            color: #e2e8f0 !important;
        }
        html.dark .flatpickr-day:hover {
            background: #1e293b !important;
            border-color: #334155 !important;
        }
        html.dark .flatpickr-day.flatpickr-disabled,
        html.dark .flatpickr-day.prevMonthDay,
        html.dark .flatpickr-day.nextMonthDay {
            color: #475569 !important;
        }
        @media print {
            html.dark,
            html.dark body,
            html.dark #app-main-content,
            html.dark .bg-white,
            html.dark .bg-slate-50 {
                background-color: #ffffff !important;
                color: #000000 !important;
            }
        }
    </style>

    <script>
        // Restore saved sidebar preference before body renders to prevent flickering
        (function() {
            try {
                if (localStorage.getItem('smartdairy_sidebar_collapsed') === 'true') {
                    document.documentElement.classList.add('sidebar-collapsed');
                }
            } catch (e) {}
        })();

        window.smartSidebarState = function() {
            let initialCollapsed = false;
            try {
                initialCollapsed = localStorage.getItem('smartdairy_sidebar_collapsed') === 'true';
            } catch (e) {}

            return {
                isSidebarCollapsed: initialCollapsed,
                isSidebarHovered: false,
                mobileMenuOpen: false,

                get isSidebarExpanded() {
                    return !this.isSidebarCollapsed || this.isSidebarHovered;
                },

                get sidebarOpen() {
                    return this.isSidebarExpanded;
                },

                initSidebar() {
                    this.syncHtmlClasses();
                    this.applyAccessibleLabels();
                },

                toggleSidebar() {
                    this.isSidebarCollapsed = !this.isSidebarCollapsed;
                    this.isSidebarHovered = false;
                    try {
                        localStorage.setItem('smartdairy_sidebar_collapsed', this.isSidebarCollapsed ? 'true' : 'false');
                    } catch (e) {}
                    this.syncHtmlClasses();
                    this.updateCollapsedTooltips();
                },

                handleSidebarMouseEnter() {
                    if (window.innerWidth >= 1024 && this.isSidebarCollapsed) {
                        this.isSidebarHovered = true;
                        this.syncHtmlClasses();
                        this.updateCollapsedTooltips();
                    }
                },

                handleSidebarMouseLeave() {
                    if (this.isSidebarHovered) {
                        this.isSidebarHovered = false;
                        this.syncHtmlClasses();
                        this.updateCollapsedTooltips();
                    }
                },

                syncHtmlClasses() {
                    const root = document.documentElement;
                    root.classList.toggle('sidebar-collapsed', this.isSidebarCollapsed);
                    root.classList.toggle('sidebar-hovered', this.isSidebarCollapsed && this.isSidebarHovered);
                },

                applyAccessibleLabels() {
                    const items = document.querySelectorAll('#sidebarNav a, #sidebarNav button');
                    items.forEach(el => {
                        const labelEl = el.querySelector('span');
                        const labelText = labelEl ? labelEl.textContent.trim() : el.textContent.trim();
                        if (labelText) {
                            el.setAttribute('aria-label', labelText);
                            el.dataset.menuLabel = labelText;
                        }
                    });
                    this.updateCollapsedTooltips();
                },

                updateCollapsedTooltips() {
                    const showNativeTooltip = this.isSidebarCollapsed && !this.isSidebarHovered;
                    const items = document.querySelectorAll('#sidebarNav a, #sidebarNav button');
                    items.forEach(el => {
                        const label = el.dataset.menuLabel;
                        if (!label) return;
                        if (showNativeTooltip) {
                            el.setAttribute('title', label);
                        } else {
                            el.removeAttribute('title');
                        }
                    });
                }
            };
        };
    </script>
</head>
<body class="bg-[#F8FAFC] text-slate-800 antialiased min-h-screen flex overflow-x-hidden w-full max-w-full"
      style="font-family: 'Plus Jakarta Sans', sans-serif;"
      x-data="smartSidebarState()"
      x-init="initSidebar()">

    <!-- Sidebar -->
    <aside 
        id="app-sidebar"
        @mouseenter="handleSidebarMouseEnter()"
        @mouseleave="handleSidebarMouseLeave()"
        class="fixed inset-y-0 left-0 z-40 w-64 bg-white border-r border-slate-200 flex flex-col transition-all duration-200 lg:translate-x-0"
        :class="[
            mobileMenuOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
            isSidebarExpanded ? 'lg:w-64' : 'lg:w-[72px]',
            (isSidebarCollapsed && isSidebarHovered) ? 'lg:shadow-xl' : ''
        ]"
    >
        <!-- Brand / User Header matching screenshot -->
        <div class="sidebar-header p-3.5 border-b border-slate-100 flex items-center justify-between gap-1">
            <a href="{{ route('dashboard') }}" class="sidebar-brand-link flex items-center space-x-2.5 min-w-0">
                <img src="{{ asset('logo.PNG') }}" alt="SmartDairyWala" class="h-9 w-auto object-contain max-w-[130px] shrink-0">
                <div class="truncate">
                    <span class="text-[10px] text-[#002e79] font-black block uppercase tracking-wider truncate">
                        {{ auth()->user()->role ? ucfirst(str_replace('_', ' ', auth()->user()->role)) : 'Owner' }}
                    </span>
                </div>
            </a>

            <div class="flex items-center gap-1 shrink-0">
                <a href="{{ route('home') }}" target="_blank" title="View Public Website" aria-label="View Public Website" class="sidebar-ext-link text-slate-400 hover:text-[#002e79] p-1.5 rounded-lg hover:bg-slate-100 transition">
                    <i data-lucide="external-link" class="w-4 h-4"></i>
                </a>

                <!-- Desktop Collapse / Expand Toggle Button -->
                <button type="button"
                        @click.stop="toggleSidebar()"
                        :title="isSidebarCollapsed ? 'Expand sidebar' : 'Collapse sidebar'"
                        :aria-label="isSidebarCollapsed ? 'Expand sidebar' : 'Collapse sidebar'"
                        :aria-expanded="isSidebarExpanded ? 'true' : 'false'"
                        class="hidden lg:inline-flex items-center justify-center w-7 h-7 rounded-lg border transition cursor-pointer"
                        :class="isSidebarCollapsed ? 'bg-emerald-50 text-[#002e79] border-emerald-200 hover:bg-emerald-100' : 'text-slate-400 hover:text-[#002e79] border-transparent hover:border-slate-200 hover:bg-slate-100'">
                    <span x-show="!isSidebarCollapsed" class="inline-flex items-center justify-center">
                        <i data-lucide="panel-left-close" class="w-4 h-4"></i>
                    </span>
                    <span x-show="isSidebarCollapsed" x-cloak class="inline-flex items-center justify-center">
                        <i data-lucide="panel-left-open" class="w-4 h-4"></i>
                    </span>
                </button>

                <button type="button" @click="mobileMenuOpen = false" aria-label="Close mobile menu" class="lg:hidden text-slate-400 hover:text-slate-600 p-1">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
        </div>

        <!-- Search menu box -->
        <div class="sidebar-search-container px-3 pt-3">
            <div class="relative">
                <i data-lucide="search" class="sidebar-search-icon w-4 h-4 text-slate-400 absolute left-3 top-2.5 pointer-events-none transition-all duration-150"></i>
                <input 
                    type="text" 
                    id="sidebarSearch"
                    placeholder="Search menu..." 
                    aria-label="Search menu"
                    class="w-full pl-9 pr-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg text-slate-600 placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-emerald-500 focus:bg-white transition"
                    onkeyup="filterSidebar(this.value)"
                >
            </div>
        </div>

        <!-- Navigation Links -->
        <nav class="flex-1 px-3 py-3 overflow-y-auto sidebar-scroll space-y-4 text-xs font-medium" id="sidebarNav">
            
            <!-- OVERVIEW -->
            <div class="menu-group">
                <p class="px-2 pb-1 text-[10px] font-bold tracking-wider uppercase text-slate-400">Overview</p>
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('dashboard') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                    <i data-lucide="layout-dashboard" class="w-4 h-4 {{ request()->routeIs('dashboard') ? 'text-emerald-600' : 'text-slate-400' }}"></i>
                    <span>Dashboard</span>
                </a>
                @if(!auth()->user()->isSuperAdmin() || session()->has('active_dairy_id'))
                    @php
                        $sidebarUnreadNotifs = \App\Models\Notification::unreadCountForCurrentContext();
                        $sidebarActiveDairy = \App\Models\Dairy::current();
                        $isBranchContext = $sidebarActiveDairy && $sidebarActiveDairy->isBranch();
                    @endphp
                    <a href="{{ route('notifications.index') }}" class="flex items-center justify-between px-3 py-2 rounded-lg transition {{ request()->routeIs('notifications.*') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <div class="flex items-center gap-2.5">
                            <i data-lucide="bell" class="w-4 h-4 {{ request()->routeIs('notifications.*') ? 'text-emerald-600' : 'text-slate-400' }}"></i>
                            <span>Notifications</span>
                        </div>
                        @if($sidebarUnreadNotifs > 0)
                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-500 text-white leading-none">
                                {{ $sidebarUnreadNotifs > 99 ? '99+' : $sidebarUnreadNotifs }}
                            </span>
                        @endif
                    </a>
                    <!-- Dairy Subscription Menu -->
                    <a href="{{ route('dairy.subscription.index') }}" class="flex items-center justify-between px-3 py-2 rounded-lg transition {{ request()->routeIs('dairy.subscription.*') ? 'bg-amber-50 text-amber-800 font-bold border border-amber-200' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <div class="flex items-center gap-2.5">
                            <i data-lucide="sparkles" class="w-4 h-4 text-amber-500"></i>
                            <span>My Subscription</span>
                        </div>
                        <span class="text-[9px] px-1.5 py-0.2 bg-amber-100 text-amber-800 font-bold rounded">Plan</span>
                    </a>
                    @if(!$isBranchContext && auth()->user()->isDairyAdmin())
                        <!-- Branches Management & Request Menu (Hidden automatically inside Branch login) -->
                        <a href="{{ route('branches.index') }}" class="flex items-center justify-between px-3 py-2 rounded-lg transition {{ request()->routeIs('branches.*') ? 'bg-indigo-50 text-indigo-800 font-bold border border-indigo-200' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <div class="flex items-center gap-2.5">
                                <i data-lucide="git-branch" class="w-4 h-4 {{ request()->routeIs('branches.*') ? 'text-indigo-600' : 'text-indigo-500' }}"></i>
                                <span>Branches (शाखाएं)</span>
                            </div>
                            <span class="text-[9px] px-1.5 py-0.2 bg-indigo-100 text-indigo-800 font-bold rounded">Branch</span>
                        </a>
                    @endif
                @endif
            </div>

            @if(auth()->check() && auth()->user()->isSuperAdmin() && !session()->has('active_dairy_id'))
                <!-- SUPER ADMIN PLATFORM ONLY 4 MENUS (Exact requirement) -->
                <div class="menu-group">
                    <p class="px-2 pb-1 text-[10px] font-bold tracking-wider uppercase text-purple-600 flex items-center gap-1">
                        <i data-lucide="shield-check" class="w-3.5 h-3.5 text-purple-600"></i>
                        <span>Super Admin Portal</span>
                    </p>
                    </p>
                    <div class="space-y-1">
                        <!-- 1. All Dairies (CRUD) -->
                        <a href="{{ route('superadmin.dairies.index') }}" class="flex items-center justify-between px-3 py-2 rounded-lg transition {{ request()->routeIs('superadmin.dairies.*') ? 'bg-purple-100 text-purple-900 font-bold border border-purple-200' : 'text-purple-700 bg-purple-50/70 hover:bg-purple-100/70' }}">
                            <div class="flex items-center gap-2.5">
                                <i data-lucide="building-2" class="w-4 h-4 text-purple-600"></i>
                                <span>All Dairies (डेयरियां)</span>
                            </div>
                            <span class="px-1.5 py-0.2 rounded-full text-[9px] font-extrabold uppercase bg-purple-600 text-white tracking-wider">CRUD</span>
                        </a>

                        @php
                            $saPendingBranchReqs = 0;
                            try {
                                if (\Illuminate\Support\Facades\Schema::hasTable('branch_requests')) {
                                    $saPendingBranchReqs = \App\Models\BranchRequest::withoutGlobalScope('dairy_scope')->where('status', 'pending')->count();
                                }
                            } catch (\Throwable $ignored) {}
                        @endphp
                        <!-- 1b. All Branches & Branch Requests -->
                        <a href="{{ route('superadmin.branches.index') }}" class="flex items-center justify-between px-3 py-2 rounded-lg transition {{ request()->routeIs('superadmin.branches.*') ? 'bg-purple-100 text-purple-900 font-bold border border-purple-200' : 'text-slate-700 hover:bg-purple-50 hover:text-purple-900' }}">
                            <div class="flex items-center gap-2.5">
                                <i data-lucide="git-branch" class="w-4 h-4 text-purple-600"></i>
                                <span>All Branches (शाखाएं)</span>
                            </div>
                            @if($saPendingBranchReqs > 0)
                                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-400 text-slate-900 leading-none">
                                    {{ $saPendingBranchReqs }} Req
                                </span>
                            @else
                                <span class="px-1.5 py-0.2 rounded-full text-[9px] font-extrabold uppercase bg-indigo-100 text-indigo-800">Branch</span>
                            @endif
                        </a>

                        <!-- 2. All Users (CRUD) -->
                        <a href="{{ route('superadmin.users.index') }}" class="flex items-center justify-between px-3 py-2 rounded-lg transition {{ request()->routeIs('superadmin.users.*') ? 'bg-purple-100 text-purple-900 font-bold border border-purple-200' : 'text-slate-700 hover:bg-purple-50 hover:text-purple-900' }}">
                            <div class="flex items-center gap-2.5">
                                <i data-lucide="users" class="w-4 h-4 text-purple-600"></i>
                                <span>All Users (उपयोगकर्ता)</span>
                            </div>
                            <span class="px-1.5 py-0.2 rounded-full text-[9px] font-extrabold uppercase bg-purple-100 text-purple-800">Master</span>
                        </a>

                        <!-- 3. All Payments -->
                        <a href="{{ route('superadmin.payments.index') }}" class="flex items-center justify-between px-3 py-2 rounded-lg transition {{ request()->routeIs('superadmin.payments.*') ? 'bg-purple-100 text-purple-900 font-bold border border-purple-200' : 'text-slate-700 hover:bg-purple-50 hover:text-purple-900' }}">
                            <div class="flex items-center gap-2.5">
                                <i data-lucide="credit-card" class="w-4 h-4 text-purple-600"></i>
                                <span>All Payments (भुगतान)</span>
                            </div>
                            <span class="px-1.5 py-0.2 rounded-full text-[9px] font-extrabold uppercase bg-blue-100 text-blue-800">Finance</span>
                        </a>

                        <!-- 4. Subscriptions -->
                        <a href="{{ route('superadmin.subscriptions.index') }}" class="flex items-center justify-between px-3 py-2 rounded-lg transition {{ request()->routeIs('superadmin.subscriptions.*') ? 'bg-purple-100 text-purple-900 font-bold border border-purple-200' : 'text-slate-700 hover:bg-purple-50 hover:text-purple-900' }}">
                            <div class="flex items-center gap-2.5">
                                <i data-lucide="layers" class="w-4 h-4 text-purple-600"></i>
                                <span>Subscriptions (सदस्यता)</span>
                            </div>
                            <span class="px-1.5 py-0.2 rounded-full text-[9px] font-extrabold uppercase bg-emerald-100 text-emerald-800">Dairy</span>
                        </a>

                        <!-- 5. Plans (CRUD) -->
                        <a href="{{ route('superadmin.plans.index') }}" class="flex items-center justify-between px-3 py-2 rounded-lg transition {{ request()->routeIs('superadmin.plans.*') ? 'bg-purple-100 text-purple-900 font-bold border border-purple-200' : 'text-slate-700 hover:bg-purple-50 hover:text-purple-900' }}">
                            <div class="flex items-center gap-2.5">
                                <i data-lucide="package" class="w-4 h-4 text-purple-600"></i>
                                <span>Plans (प्लान्स CRUD)</span>
                            </div>
                            <span class="px-1.5 py-0.2 rounded-full text-[9px] font-extrabold uppercase bg-amber-100 text-amber-800">Plans</span>
                        </a>
                    </div>
                </div>
            @endif

            @if(!auth()->user()->isSuperAdmin() || session()->has('active_dairy_id'))
            <!-- DAIRY OPERATIONAL MODULES (Filtered by Dairy Subscription) -->

            @if(auth()->user()->canAccessModule('procurement'))
            <!-- MILK PROCUREMENT -->
            <div class="menu-group">
                <p class="px-2 pb-1 text-[10px] font-bold tracking-wider uppercase text-slate-400">Procurement & Farmers</p>
                <div class="space-y-0.5">
                    @if(auth()->user()->hasSubPermission('collections', 'view'))
                    <a href="{{ route('collections.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('collections.index*') && !request()->routeIs('collections.create') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="milk" class="w-4 h-4 text-slate-400"></i>
                        <span>Collection</span>
                    </a>
                    @endif
                    @if(auth()->user()->hasSubPermission('farmers', 'view'))
                    <a href="{{ route('farmers.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('farmers.*') && !request()->routeIs('farmers.settlements*') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="users" class="w-4 h-4 text-slate-400"></i>
                        <span>Farmers Master</span>
                    </a>
                    @endif
                    @if(auth()->user()->hasSubPermission('mobile_dairy', 'view'))
                    <a href="{{ route('mobile-dairy.index') }}" class="flex items-center justify-between px-3 py-2 rounded-lg transition {{ request()->routeIs('mobile-dairy.*') ? 'bg-emerald-50 text-emerald-700 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <div class="flex items-center gap-2.5">
                            <i data-lucide="smartphone" class="w-4 h-4 {{ request()->routeIs('mobile-dairy.*') ? 'text-emerald-600' : 'text-slate-400' }}"></i>
                            <span>Smart Dairy Suite</span>
                        </div>
                        <span class="px-1.5 py-0.2 rounded-full text-[9px] font-extrabold uppercase bg-emerald-600 text-white tracking-wider">8-in-1</span>
                    </a>
                    @endif
                    @if(auth()->user()->hasSubPermission('rates', 'view'))
                    <a href="{{ route('rates.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('rates.*') && request('category') !== 'milk_sale' ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="calculator" class="w-4 h-4 text-slate-400"></i>
                        <span>Rate Charts (Fat/SNF)</span>
                    </a>
                    @endif
                    @if(auth()->user()->hasSubPermission('settlements', 'view'))
                    <a href="{{ route('settlements.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('settlements.*') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="receipt" class="w-4 h-4 text-slate-400"></i>
                        <span>Farmer Settlements</span>
                    </a>
                    @endif
                    @if(auth()->user()->hasSubPermission('advances', 'view'))
                    <a href="{{ route('advances.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('advances.*') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="hand-coins" class="w-4 h-4 {{ request()->routeIs('advances.*') ? 'text-emerald-600' : 'text-slate-400' }}"></i>
                        <span>Advance & Loans</span>
                    </a>
                    @endif
                    @if(auth()->user()->hasSubPermission('deductions', 'view'))
                    <a href="{{ route('deductions.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('deductions.*') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="minus-circle" class="w-4 h-4 {{ request()->routeIs('deductions.*') ? 'text-emerald-600' : 'text-slate-400' }}"></i>
                        <span>Deductions</span>
                    </a>
                    @endif
                    @if(auth()->user()->hasSubPermission('deduction_categories', 'view'))
                    <a href="{{ route('deduction-categories.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('deduction-categories.*') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="tag" class="w-4 h-4 {{ request()->routeIs('deduction-categories.*') ? 'text-emerald-600' : 'text-slate-400' }}"></i>
                        <span>Deductions Category</span>
                    </a>
                    @endif
                    @if(auth()->user()->hasSubPermission('wallets', 'view'))
                    <a href="{{ route('wallets.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('wallets.*') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="wallet" class="w-4 h-4 {{ request()->routeIs('wallets.*') ? 'text-emerald-600' : 'text-slate-400' }}"></i>
                        <span>Deduction Wallet</span>
                    </a>
                    @endif
                    @if(auth()->user()->hasSubPermission('farmer_invoices', 'view'))
                    <a href="{{ route('farmer-invoices.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('farmer-invoices.*') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="file-text" class="w-4 h-4 {{ request()->routeIs('farmer-invoices.*') ? 'text-emerald-600' : 'text-slate-400' }}"></i>
                        <span>Farmer Invoices</span>
                    </a>
                    @endif
                </div>
            </div>
            @endif

            @if(auth()->user()->canAccessModule('milk_sales'))
            <!-- MILK SALE & COMMERCIAL BUYERS (Matching Reference media_1791389566806.png) -->
            <div class="menu-group">
                <p class="px-2 pb-1 text-[10px] font-bold tracking-wider uppercase text-slate-400">Milk Sales & Buyers</p>
                <div class="space-y-0.5">
                    @if(auth()->user()->hasSubPermission('milk_sales_entry', 'view'))
                    <a href="{{ route('milk-sales.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ (request()->routeIs('milk-sales.index') || request()->routeIs('milk-sales.slip')) ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="shopping-cart" class="w-4 h-4 {{ (request()->routeIs('milk-sales.index') || request()->routeIs('milk-sales.slip')) ? 'text-emerald-600' : 'text-slate-400' }}"></i>
                        <span>Milk Sale</span>
                    </a>
                    @endif
                    @if(auth()->user()->hasSubPermission('buyers', 'view'))
                    <a href="{{ route('buyers.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('buyers.index') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="users-round" class="w-4 h-4 {{ request()->routeIs('buyers.index') ? 'text-emerald-600' : 'text-slate-400' }}"></i>
                        <span>Buyer</span>
                    </a>
                    @endif
                    @if(auth()->user()->hasSubPermission('buyers_khata', 'view'))
                    <a href="{{ route('buyers.khata') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('buyers.khata*') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="book-open" class="w-4 h-4 {{ request()->routeIs('buyers.khata*') ? 'text-emerald-600' : 'text-slate-400' }}"></i>
                        <span>Buyer Khata</span>
                    </a>
                    @endif
                    @if(auth()->user()->hasSubPermission('buyer_invoices', 'view'))
                    <a href="{{ route('buyer-invoices.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ (request()->routeIs('buyer-invoices.*') || request()->routeIs('milk-sales.invoices*')) ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="receipt" class="w-4 h-4 {{ (request()->routeIs('buyer-invoices.*') || request()->routeIs('milk-sales.invoices*')) ? 'text-emerald-600' : 'text-slate-400' }}"></i>
                        <span>Customer Bill</span>
                    </a>
                    @endif
                    @if(auth()->user()->hasSubPermission('milk_sales_rates', 'view'))
                    <a href="{{ route('rates.index', ['category' => 'milk_sale']) }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ (request()->routeIs('rates.*') && request('category') === 'milk_sale') || request()->routeIs('milk-sales.rate-chart*') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="table-properties" class="w-4 h-4 {{ (request()->routeIs('rates.*') && request('category') === 'milk_sale') || request()->routeIs('milk-sales.rate-chart*') ? 'text-emerald-600' : 'text-slate-400' }}"></i>
                        <span>Rate Chart</span>
                    </a>
                    @endif
                    @if(auth()->user()->hasSubPermission('milk_sales_reports', 'view'))
                    <!-- Sales Details Report (Direct Sidebar Link) -->
                    <a href="{{ route('reports.milk-sales.date-wise') }}" class="flex items-center justify-between px-3 py-2 rounded-lg transition {{ request()->routeIs('reports.milk-sales.*') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <div class="flex items-center gap-2.5">
                            <i data-lucide="file-spreadsheet" class="w-4 h-4 {{ request()->routeIs('reports.milk-sales.*') ? 'text-emerald-600' : 'text-slate-400' }}"></i>
                            <span>Sale Report</span>
                        </div>
                        <span class="text-[9px] px-1.5 py-0.5 bg-emerald-100 text-emerald-800 font-bold rounded">New</span>
                    </a>
                    @endif
                </div>
            </div>
            @endif

            @if(auth()->user()->canAccessModule('fleet'))
            <!-- DRIVERS & FLEET VEHICLES (Matching Reference media_1791389924187.png & media_1791389941427.png) -->
            <div class="menu-group">
                <p class="px-2 pb-1 text-[10px] font-bold tracking-wider uppercase text-slate-400">Driver / Vehicles</p>
                <div class="space-y-0.5">
                    @if(auth()->user()->hasSubPermission('drivers', 'view'))
                    <a href="{{ route('drivers.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('drivers.*') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="user-check" class="w-4 h-4 {{ request()->routeIs('drivers.*') ? 'text-emerald-600' : 'text-slate-400' }}"></i>
                        <span>Add Driver</span>
                    </a>
                    @endif
                    @if(auth()->user()->hasSubPermission('vehicles', 'view'))
                    <a href="{{ route('vehicles.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('vehicles.index') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="truck" class="w-4 h-4 {{ request()->routeIs('vehicles.index') ? 'text-emerald-600' : 'text-slate-400' }}"></i>
                        <span>Add Vehicle</span>
                    </a>
                    @endif
                    @if(auth()->user()->hasSubPermission('vehicle_advances', 'view'))
                    <a href="{{ route('vehicles.advances.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('vehicles.advances.*') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="hand-coins" class="w-4 h-4 {{ request()->routeIs('vehicles.advances.*') ? 'text-emerald-600' : 'text-slate-400' }}"></i>
                        <span>Vehicle Advance</span>
                    </a>
                    @endif
                </div>
            </div>
            @endif

            @if(auth()->user()->canAccessModule('products'))
            <!-- PRODUCTS & INVENTORY -->
            <div class="menu-group">
                <p class="px-2 pb-1 text-[10px] font-bold tracking-wider uppercase text-slate-400">Products & Inventory</p>
                <div class="space-y-0.5">
                    @php
                        $canAnyProductSub = auth()->user()->hasSubPermission('products_list', 'view')
                            || auth()->user()->hasSubPermission('product_categories', 'view')
                            || auth()->user()->hasSubPermission('purchases', 'view')
                            || auth()->user()->hasSubPermission('product_sales', 'view')
                            || auth()->user()->hasSubPermission('inventory', 'view');
                    @endphp
                    @if($canAnyProductSub)
                    <!-- Product Dropdown -->
                    <div x-data="{ open: {{ (request()->routeIs('products.*') || request()->routeIs('purchases.*') || request()->routeIs('product-sales.*') || request()->routeIs('inventory.*') || request()->routeIs('pos.history')) ? 'true' : 'false' }} }" class="space-y-0.5">
                        <button type="button" @click="open = !open" class="w-full flex items-center justify-between px-3 py-2 rounded-lg transition {{ (request()->routeIs('products.*') || request()->routeIs('purchases.*') || request()->routeIs('product-sales.*') || request()->routeIs('inventory.*')) ? 'bg-emerald-50/70 text-emerald-800 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <div class="flex items-center gap-2.5">
                                <i data-lucide="boxes" class="w-4 h-4 {{ (request()->routeIs('products.*') || request()->routeIs('purchases.*') || request()->routeIs('product-sales.*') || request()->routeIs('inventory.*')) ? 'text-emerald-600' : 'text-slate-400' }}"></i>
                                <span>Products</span>
                            </div>
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200" :class="open ? 'rotate-180 text-emerald-600' : ''"></i>
                        </button>
                        
                        <div x-show="open" x-cloak class="pl-7 pr-1 py-1 space-y-0.5 border-l-2 border-emerald-100 ml-3">
                            @if(auth()->user()->hasSubPermission('products_list', 'view'))
                            <!-- All Products / List -->
                            <a href="{{ route('products.index') }}" class="flex items-center justify-between px-2.5 py-1.5 rounded-md transition text-[11px] {{ request()->routeIs('products.index') ? 'text-emerald-700 font-bold bg-emerald-50' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                                <span>All Products</span>
                                <span class="text-[10px] px-1.5 py-0.2 bg-slate-100 rounded text-slate-500 font-normal">Catalog</span>
                            </a>
                            @endif

                            @if(auth()->user()->hasSubPermission('products_list', 'create'))
                            <!-- Add New Product -->
                            <a href="{{ route('products.index', ['open_create' => 1]) }}" 
                               @if(request()->routeIs('products.index')) @click.prevent="window.dispatchEvent(new CustomEvent('open-add-product'))" @endif
                               class="flex items-center justify-between px-2.5 py-1.5 rounded-md transition text-[11px] {{ (request()->routeIs('products.create') || request('open_create')) ? 'text-emerald-700 font-bold bg-emerald-50' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                                <span>+ Add Product</span>
                            </a>
                            @endif

                            @if(auth()->user()->hasSubPermission('product_categories', 'view'))
                            <!-- Categories Master -->
                            <a href="{{ route('products.categories.index') }}" class="flex items-center justify-between px-2.5 py-1.5 rounded-md transition text-[11px] {{ request()->routeIs('products.categories.*') ? 'text-emerald-700 font-bold bg-emerald-50' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                                <span>Categories</span>
                                <span class="text-[10px] px-1.5 py-0.2 bg-slate-100 rounded text-slate-500 font-normal">Master</span>
                            </a>
                            @endif

                            @if(auth()->user()->hasSubPermission('purchases', 'view'))
                            <!-- Buy Product (Purchase / Stock Inward) -->
                            <a href="{{ route('purchases.index') }}" class="flex items-center justify-between px-2.5 py-1.5 rounded-md transition text-[11px] {{ request()->routeIs('purchases.*') ? 'text-emerald-700 font-bold bg-emerald-50' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                                <span>Buy Product</span>
                                <span class="text-[9px] px-1.5 py-0.2 bg-emerald-50 text-emerald-600 font-semibold rounded">Purchase</span>
                            </a>
                            @endif

                            @if(auth()->user()->hasSubPermission('product_sales', 'view'))
                            <!-- Sales Product (Sales to Farmers & Outward) -->
                            <a href="{{ route('product-sales.index') }}" class="flex items-center justify-between px-2.5 py-1.5 rounded-md transition text-[11px] {{ request()->routeIs('product-sales.*') ? 'text-emerald-700 font-bold bg-emerald-50' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                                <span>Sales Product</span>
                                <span class="text-[9px] px-1.5 py-0.2 bg-sky-50 text-sky-600 font-semibold rounded">Outward</span>
                            </a>
                            @endif

                            @if(auth()->user()->hasSubPermission('inventory', 'view'))
                            <!-- Product Stock (Full Inventory Ledger) -->
                            <a href="{{ route('inventory.index') }}" class="flex items-center justify-between px-2.5 py-1.5 rounded-md transition text-[11px] {{ (request()->routeIs('inventory.index') && !request()->filled('type')) ? 'text-emerald-700 font-bold bg-emerald-50' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                                <span>Product Stock</span>
                                <span class="text-[9px] px-1.5 py-0.2 bg-amber-50 text-amber-700 font-semibold rounded">Ledger</span>
                            </a>

                            <!-- Bottle Management -->
                            <a href="{{ route('inventory.bottles') }}" class="flex items-center justify-between px-2.5 py-1.5 rounded-md transition text-[11px] {{ request()->routeIs('inventory.bottles') ? 'text-emerald-700 font-bold bg-emerald-50' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                                <span>Bottle Tracking</span>
                            </a>
                            @endif
                        </div>
                    </div>
                    @endif

                    @if(auth()->user()->hasSubPermission('dealers', 'view'))
                    <!-- Product Dealer Dropdown (Dealers & Dealers Payment) -->
                    <div x-data="{ open: {{ (request()->routeIs('dealers.*') || request()->routeIs('dealer-payments.*')) ? 'true' : 'false' }} }" class="space-y-0.5">
                        <button type="button" @click="open = !open" class="w-full flex items-center justify-between px-3 py-2 rounded-lg transition {{ (request()->routeIs('dealers.*') || request()->routeIs('dealer-payments.*')) ? 'bg-emerald-50/70 text-emerald-800 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <div class="flex items-center gap-2.5">
                                <i data-lucide="store" class="w-4 h-4 {{ (request()->routeIs('dealers.*') || request()->routeIs('dealer-payments.*')) ? 'text-emerald-600' : 'text-slate-400' }}"></i>
                                <span>Product Dealer</span>
                            </div>
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200" :class="open ? 'rotate-180 text-emerald-600' : ''"></i>
                        </button>
                        
                        <div x-show="open" x-cloak class="pl-7 pr-1 py-1 space-y-0.5 border-l-2 border-emerald-100 ml-3">
                            <!-- Dealers List -->
                            <a href="{{ route('dealers.index') }}" class="flex items-center justify-between px-2.5 py-1.5 rounded-md transition text-[11px] {{ request()->routeIs('dealers.*') ? 'text-emerald-700 font-bold bg-emerald-50' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                                <span>Dealers</span>
                                <span class="text-[9px] px-1.5 py-0.2 bg-emerald-50 text-emerald-600 font-semibold rounded">Master</span>
                            </a>

                            <!-- Dealers Payment -->
                            <a href="{{ route('dealer-payments.index') }}" class="flex items-center justify-between px-2.5 py-1.5 rounded-md transition text-[11px] {{ request()->routeIs('dealer-payments.*') ? 'text-emerald-700 font-bold bg-emerald-50' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                                <span>Dealers Payment</span>
                                <span class="text-[9px] px-1.5 py-0.2 bg-indigo-50 text-indigo-600 font-semibold rounded">Dues</span>
                            </a>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
            @endif

            @if(auth()->user()->canAccessModule('expenses'))
            <!-- EXPENSES & FINANCE -->
            <div class="menu-group">
                <p class="px-2 pb-1 text-[10px] font-bold tracking-wider uppercase text-slate-400">Expenses & Finance</p>
                <div class="space-y-0.5">
                    @if(auth()->user()->hasSubPermission('expenses_list', 'view'))
                    <a href="{{ route('expenses.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('expenses.index') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="credit-card" class="w-4 h-4 text-slate-400"></i>
                        <span>Expenses</span>
                    </a>
                    @endif
                    @if(auth()->user()->hasSubPermission('profit_loss', 'view'))
                    <a href="{{ route('expenses.profit-loss') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('expenses.profit-loss') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="trending-up" class="w-4 h-4 text-slate-400"></i>
                        <span>Profit & Loss</span>
                    </a>
                    @endif
                </div>
            </div>
            @endif

            @if(auth()->user()->canAccessModule('pos_billing'))
            <!-- SALES & CUSTOMERS -->
            <div class="menu-group">
                <p class="px-2 pb-1 text-[10px] font-bold tracking-wider uppercase text-slate-400">POS Billing & Retail</p>
                <div class="space-y-0.5">
                    @if(auth()->user()->hasSubPermission('pos_terminal', 'view'))
                    <a href="{{ route('pos.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ (request()->routeIs('pos.index') || request()->routeIs('pos.hub') || request()->routeIs('pos.terminal') || request()->routeIs('pos.reports')) ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="store" class="w-4 h-4 text-emerald-600"></i>
                        <span>POS Counter Billing</span>
                    </a>
                    @endif
                    @if(auth()->user()->hasSubPermission('pos_cashbook', 'view'))
                    <a href="{{ route('pos.cashbook') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('pos.cashbook') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="wallet" class="w-4 h-4 text-slate-400"></i>
                        <span>Counter Cashbook</span>
                    </a>
                    @endif
                    @if(auth()->user()->hasSubPermission('customers', 'view'))
                    <a href="{{ route('customers.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('customers.index') || request()->routeIs('customers.show') || request()->routeIs('customers.edit') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="user-check" class="w-4 h-4 text-slate-400"></i>
                        <span>Customers List</span>
                    </a>
                    @endif
                    @if(auth()->user()->hasSubPermission('invoices', 'view'))
                    <a href="{{ route('invoices.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('invoices.*') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="file-text" class="w-4 h-4 text-slate-400"></i>
                        <span>Invoices</span>
                    </a>
                    @endif
                    @if(auth()->user()->hasSubPermission('payments', 'view'))
                    <a href="{{ route('payments.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('payments.*') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="banknote" class="w-4 h-4 text-slate-400"></i>
                        <span>Payments Received</span>
                    </a>
                    @endif
                </div>
            </div>
            @endif

            @if(auth()->user()->canAccessModule('delivery'))
            <!-- DELIVERY OPERATIONS -->
            <div class="menu-group">
                <p class="px-2 pb-1 text-[10px] font-bold tracking-wider uppercase text-slate-400">Delivery & Dispatch</p>
                <div class="space-y-0.5">
                    @if(auth()->user()->hasSubPermission('vacations', 'view'))
                    <!-- Customer Vacations (Leave) -->
                    <a href="{{ route('vacations.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('vacations.*') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="palmtree" class="w-4 h-4 text-emerald-600"></i>
                        <span>Customer Vacations (leave)</span>
                    </a>
                    @endif
                    @if(auth()->user()->hasSubPermission('bookings', 'view'))
                    <!-- Product Pre-order Booking -->
                    <a href="{{ route('bookings.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('bookings.*') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="calendar-check" class="w-4 h-4 text-slate-400"></i>
                        <span>Product Booking</span>
                    </a>
                    @endif
                    @if(auth()->user()->hasSubPermission('load_unload', 'view'))
                    <!-- Load / Unload (Counter Sale & Delivery Sale) -->
                    <div x-data="{ open: {{ request()->routeIs('load-unload.*') ? 'true' : 'false' }} }" class="space-y-0.5">
                        <button type="button" @click="open = !open" 
                                class="w-full flex items-center justify-between px-3 py-2 rounded-lg transition {{ request()->routeIs('load-unload.*') ? 'bg-blue-50 text-[#002e79] font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <div class="flex items-center gap-2.5">
                                <i data-lucide="package-plus" class="w-4 h-4 text-[#002e79]"></i>
                                <span>Load / Unload</span>
                            </div>
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200" :class="open ? 'rotate-180 text-[#002e79]' : ''"></i>
                        </button>
                        
                        <div x-show="open" x-cloak class="pl-7 pr-1 py-1 space-y-0.5 border-l-2 border-blue-200 ml-3">
                            <a href="{{ route('load-unload.counter-sale') }}" class="flex items-center justify-between px-2.5 py-1.5 rounded-md transition text-[11px] {{ (request('type') === 'counter_sale' || request()->routeIs('load-unload.counter-sale')) ? 'text-[#002e79] font-bold bg-blue-50' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                                <span class="flex items-center gap-1.5">
                                    <i class="fa-solid fa-store text-[10px] text-blue-600"></i> Counter Sale
                                </span>
                                <span class="text-[9px] px-1.5 py-0.2 bg-blue-100/70 text-[#002e79] font-bold rounded">Load</span>
                            </a>
                            <a href="{{ route('load-unload.delivery-sale') }}" class="flex items-center justify-between px-2.5 py-1.5 rounded-md transition text-[11px] {{ (request('type') === 'delivery_sale' || request()->routeIs('load-unload.delivery-sale')) ? 'text-emerald-700 font-bold bg-emerald-50' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                                <span class="flex items-center gap-1.5">
                                    <i class="fa-solid fa-truck-ramp-box text-[10px] text-emerald-600"></i> Delivery Sale
                                </span>
                                <span class="text-[9px] px-1.5 py-0.2 bg-emerald-100 text-emerald-800 font-bold rounded">Stock</span>
                            </a>
                        </div>
                    </div>
                    @endif

                    @if(auth()->user()->hasSubPermission('dispatch', 'view'))
                    <!-- Milk Dispatched -->
                    <a href="{{ route('dispatch.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('dispatch.*') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="truck" class="w-4 h-4 text-emerald-600"></i>
                        <span>Milk Dispatched</span>
                    </a>
                    @endif
                    @if(auth()->user()->hasSubPermission('delivery_board', 'view'))
                    <a href="{{ route('delivery.board') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('delivery.board') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="clipboard-list" class="w-4 h-4 text-emerald-600"></i>
                        <span>Delivery Entries</span>
                        <span class="ml-auto text-[9px] px-1.5 py-0.2 bg-emerald-100 text-emerald-800 font-bold rounded">Live</span>
                    </a>
                    @endif
                    @if(auth()->user()->hasSubPermission('delivery_boy_app', 'view'))
                    <a href="{{ route('delivery.boy-app') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('delivery.boy-app') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="bike" class="w-4 h-4 text-emerald-600"></i>
                        <span>Delivery Boy App</span>
                    </a>
                    @endif
                    @if(auth()->user()->hasSubPermission('delivery_routes', 'view'))
                    <a href="{{ route('delivery.routes') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('delivery.routes') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="map-pin" class="w-4 h-4 text-slate-400"></i>
                        <span>Delivery Routes</span>
                    </a>
                    @endif
                </div>
            </div>
            @endif

            @if(auth()->user()->canAccessModule('staff'))
            <!-- STAFF MANAGEMENT -->
            <div class="menu-group">
                <p class="px-2 pb-1 text-[10px] font-bold tracking-wider uppercase text-slate-400">Staff & HR Management</p>
                <div class="space-y-0.5">
                    @if(auth()->user()->hasSubPermission('staff_members', 'view'))
                    <a href="{{ route('staff.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('staff.index') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="users" class="w-4 h-4 text-slate-400"></i>
                        <span>Staff Members</span>
                    </a>
                    @endif
                    @if(auth()->user()->hasSubPermission('staff_attendance', 'view'))
                    <a href="{{ route('staff.attendance') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('staff.attendance') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="user-check" class="w-4 h-4 text-slate-400"></i>
                        <span>Staff Attendance</span>
                    </a>
                    @endif
                    @if(auth()->user()->hasSubPermission('staff_advances', 'view'))
                    <a href="{{ route('staff.advances') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('staff.advances') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="badge-indian-rupee" class="w-4 h-4 text-amber-500"></i>
                        <span>Staff Advances</span>
                    </a>
                    @endif
                    @if(auth()->user()->hasSubPermission('staff_salaries', 'view'))
                    <a href="{{ route('staff.salaries') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('staff.salaries') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="wallet-2" class="w-4 h-4 text-emerald-600"></i>
                        <span>Staff Salary List</span>
                    </a>
                    @endif
                </div>
            </div>
            @endif

            <!-- REPORTS & SETTINGS -->
            @if(auth()->user()->canAccessModule('reports'))
            <div class="menu-group">
                <p class="px-2 pb-1 text-[10px] font-bold tracking-wider uppercase text-slate-400">Reports & Settings</p>
                <div class="space-y-0.5">
                    @if(auth()->user()->hasSubPermission('reports_analytics', 'view'))
                    <a href="{{ route('reports.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('reports.*') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="bar-chart-3" class="w-4 h-4 text-slate-400"></i>
                        <span>Reports & Analytics</span>
                    </a>
                    @endif

                    @if(auth()->user()->hasSubPermission('settings', 'view'))
                    <!-- Dairy Settings & Center Information -->
                    <div x-data="{ open: {{ request()->routeIs('settings.*') ? 'true' : 'false' }} }" class="space-y-0.5">
                        <button type="button" @click="open = !open" 
                                class="w-full flex items-center justify-between px-3 py-2 rounded-lg transition {{ request()->routeIs('settings.*') ? 'bg-emerald-50 text-emerald-800 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <div class="flex items-center gap-2.5">
                                <i data-lucide="settings" class="w-4 h-4 text-emerald-600"></i>
                                <span>Settings</span>
                            </div>
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200" :class="open ? 'rotate-180 text-emerald-700' : ''"></i>
                        </button>
                        
                        <div x-show="open" x-cloak class="pl-7 pr-1 py-1 space-y-0.5 border-l-2 border-emerald-200 ml-3">
                            <a href="{{ route('settings.center-information') }}" class="flex items-center justify-between px-2.5 py-1.5 rounded-md transition text-[11px] {{ request()->routeIs('settings.center-information') ? 'text-emerald-700 font-bold bg-emerald-50' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                                <span class="flex items-center gap-1.5">
                                    <i class="fa-solid fa-circle text-[6px] text-emerald-500"></i> Center Information
                                </span>
                            </a>
                            <a href="{{ route('settings.index') }}" class="flex items-center justify-between px-2.5 py-1.5 rounded-md transition text-[11px] {{ request()->routeIs('settings.index') ? 'text-emerald-700 font-bold bg-emerald-50' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                                <span class="flex items-center gap-1.5">
                                    <i class="fa-solid fa-circle text-[6px] text-slate-400"></i> General Settings
                                </span>
                            </a>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
            @endif
            @endif

        </nav>

        <!-- Current User Footer & Logout -->
        <div class="sidebar-user-footer p-3 border-t border-slate-200 bg-slate-50/50">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-2 truncate">
                    <div class="w-8 h-8 rounded-full bg-slate-200 text-slate-700 font-bold flex items-center justify-center text-xs shrink-0"
                         title="{{ auth()->user()->name }} ({{ ucfirst(str_replace('_', ' ', auth()->user()->role)) }})">
                        {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                    </div>
                    <div class="sidebar-user-details truncate">
                        <p class="text-xs font-semibold text-slate-800 truncate leading-tight">{{ auth()->user()->name }}</p>
                        <p class="text-[10px] text-slate-500 capitalize">{{ str_replace('_', ' ', auth()->user()->role) }}</p>
                    </div>
                </div>
                <form action="{{ route('logout') }}" method="POST" class="sidebar-logout-form shrink-0">
                    @csrf
                    <button type="submit" title="Sign out" aria-label="Sign out" class="text-slate-400 hover:text-rose-600 p-1.5 rounded-md hover:bg-rose-50 transition">
                        <i data-lucide="log-out" class="w-4 h-4"></i>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <!-- Mobile Backdrop Overlay -->
    <div x-show="mobileMenuOpen" 
         x-cloak 
         @click="mobileMenuOpen = false" 
         class="fixed inset-0 z-30 bg-slate-900/40 backdrop-blur-2xs lg:hidden transition-opacity"></div>

    <!-- Main Content Area -->
    <div id="app-main-content"
         class="flex-1 lg:pl-64 flex flex-col min-w-0 max-w-full min-h-screen overflow-x-hidden transition-[padding] duration-200"
         :class="isSidebarExpanded ? 'lg:pl-64' : 'lg:pl-[72px]'">
        
        @if(session()->has('parent_dairy_switch_from'))
            <!-- Parent Dairy -> Branch Impersonation Sticky Banner -->
            <div class="bg-gradient-to-r from-indigo-600 via-blue-600 to-indigo-700 text-white px-4 py-2 text-xs flex flex-wrap items-center justify-between shadow-md sticky top-0 z-40 border-b border-indigo-400">
                <div class="flex items-center space-x-2">
                    <span class="px-2 py-0.5 rounded-full bg-black/25 font-bold uppercase tracking-wider text-[10px] flex items-center gap-1">
                        <i data-lucide="git-branch" class="w-3.5 h-3.5"></i>
                        Active Branch
                    </span>
                    <span>Managing Branch: <strong>{{ session('impersonating_dairy_name', 'Branch #' . session('active_dairy_id')) }}</strong> ({{ session('impersonating_dairy_code') }})</span>
                    <span class="hidden sm:inline text-indigo-200">• Parent: {{ session('parent_dairy_switch_name') }}</span>
                </div>
                <div class="flex items-center space-x-2 mt-1 sm:mt-0">
                    <a href="{{ route('branches.stop-impersonate') }}" class="bg-white text-indigo-800 px-3 py-1 rounded-lg font-bold text-xs hover:bg-indigo-50 transition shadow-2xs flex items-center gap-1">
                        <i data-lucide="log-out" class="w-3 h-3"></i>
                        <span>Exit Branch / मुख्य डेयरी में जाएं</span>
                    </a>
                </div>
            </div>
        @elseif(auth()->check() && auth()->user()->isSuperAdmin() && session()->has('active_dairy_id'))
            <!-- Super Admin Impersonation Sticky Banner (Super Admin Only) -->
            <div class="bg-gradient-to-r from-amber-500 via-orange-500 to-amber-600 text-white px-4 py-2 text-xs flex flex-wrap items-center justify-between shadow-md sticky top-0 z-40 border-b border-orange-400">
                <div class="flex items-center space-x-2">
                    <span class="px-2 py-0.5 rounded-full bg-black/25 font-bold uppercase tracking-wider text-[10px] flex items-center gap-1">
                        <i data-lucide="{{ session('active_branch_mode') ? 'git-branch' : 'building-2' }}" class="w-3.5 h-3.5"></i>
                        {{ session('active_branch_mode') ? 'Active Branch' : 'Active Dairy' }}
                    </span>
                    <span>Currently Managing: <strong>{{ session('impersonating_dairy_name', 'Dairy #' . session('active_dairy_id')) }}</strong></span>
                </div>
                <div class="flex items-center space-x-2 mt-1 sm:mt-0">
                    <a href="{{ route('superadmin.dairies.index') }}" class="underline text-amber-100 hover:text-white mr-2 text-[11px]">
                        All Dairies
                    </a>
                    <a href="{{ route('superadmin.branches.index') }}" class="underline text-amber-100 hover:text-white mr-2 text-[11px]">
                        All Branches
                    </a>
                    <a href="{{ route('superadmin.dairies.stop-impersonate') }}" class="bg-white text-orange-800 px-3 py-1 rounded-lg font-bold text-xs hover:bg-orange-50 transition shadow-2xs flex items-center gap-1">
                        <i data-lucide="log-out" class="w-3 h-3"></i>
                        <span>{{ session('active_branch_mode') ? 'Exit Branch / बाहर निकलें' : 'Exit Dairy / बाहर निकलें' }}</span>
                    </a>
                </div>
            </div>
        @endif

        <!-- Top Navigation Bar -->
        <header class="sticky top-0 z-30 bg-white/90 backdrop-blur border-b border-slate-200 px-4 sm:px-6 py-2.5 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <button type="button" @click="mobileMenuOpen = true" aria-label="Open mobile menu" class="lg:hidden text-slate-500 hover:text-slate-700 p-1">
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </button>
                <div>
                    <nav class="flex text-[11px] text-slate-400 font-medium space-x-1.5">
                        <a href="{{ route('dashboard') }}" class="hover:text-slate-600">Dashboard</a>
                        <span>/</span>
                        <span class="text-slate-700 font-medium">@yield('breadcrumb', 'Overview')</span>
                    </nav>
                    <h2 class="text-lg font-bold text-slate-900 leading-tight">@yield('header_title', 'Dairy Platform')</h2>
                </div>
            </div>

            <!-- Topbar right actions matching screenshot -->
            <div class="flex items-center space-x-2 sm:space-x-4">

                <!-- Live IST (Asia/Kolkata) Clock -->
                <div class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200/80 text-slate-700 text-xs font-mono font-semibold select-none"
                     title="India Standard Time (Asia/Kolkata)"
                     x-data="{
                         timeStr: '',
                         dateStr: '',
                         tick() {
                             const now = new Date();
                             this.timeStr = new Intl.DateTimeFormat('en-IN', {
                                 timeZone: 'Asia/Kolkata',
                                 hour: '2-digit',
                                 minute: '2-digit',
                                 second: '2-digit',
                                 hour12: true
                             }).format(now);
                             this.dateStr = new Intl.DateTimeFormat('en-IN', {
                                 timeZone: 'Asia/Kolkata',
                                 day: '2-digit',
                                 month: 'short'
                             }).format(now);
                         }
                     }"
                     x-init="tick(); setInterval(() => tick(), 1000)">
                    <i data-lucide="clock" class="w-3.5 h-3.5 text-emerald-600 shrink-0"></i>
                    <span class="text-slate-500 font-sans text-[11px] font-semibold" x-text="dateStr"></span>
                    <span class="text-slate-300">•</span>
                    <span class="text-slate-900 font-bold" x-text="timeStr"></span>
                </div>

                <!-- PWA Install App Button (Hidden automatically when running as installed standalone app) -->
                <button type="button"
                        id="pwa-install-btn"
                        onclick="window.triggerPwaInstall()"
                        title="Install SmartDairyWala as Desktop / Mobile App"
                        class="hidden items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-emerald-50 hover:bg-emerald-100 text-[#002e79] border border-emerald-200 transition shadow-2xs cursor-pointer">
                    <i data-lucide="download" class="w-3.5 h-3.5 text-[#002e79]"></i>
                    <span class="hidden md:inline">Install App</span>
                </button>
                
              

                <!-- Quick Role Switcher (Convenient demo testing for all 13 roles) -->
                <!-- <div class="relative" x-data="{ open: false }">
                    <button @click="open = !open" class="text-xs bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium px-2.5 py-1.5 rounded-lg flex items-center gap-1.5 border border-slate-200 transition">
                        <i data-lucide="user-check" class="w-3.5 h-3.5 text-emerald-600"></i>
                        <span class="hidden sm:inline">Role Switch:</span>
                        <span class="font-bold text-emerald-700 capitalize">{{ str_replace('_', ' ', auth()->user()->role) }}</span>
                        <i data-lucide="chevron-down" class="w-3 h-3 text-slate-400"></i>
                    </button>
                    <div x-show="open" @click.away="open = false" x-cloak class="absolute right-0 mt-2 w-64 bg-white border border-slate-200 rounded-xl shadow-xl py-2 z-50 text-xs">
                        <p class="px-3 py-1 text-[10px] uppercase font-bold text-slate-400">Quick Test Any Role</p>
                        @php
                            try {
                                $switcherUsers = \App\Models\User::all();
                            } catch (\Throwable $e) {
                                $switcherUsers = collect();
                            }
                        @endphp
                        @foreach($switcherUsers as $u)
                            <a href="{{ route('login.demo', $u->id) }}" class="flex items-center justify-between px-3 py-2 hover:bg-emerald-50 text-slate-700 hover:text-emerald-800">
                                <div>
                                    <p class="font-semibold">{{ $u->name }}</p>
                                    <span class="text-[10px] text-slate-400">{{ ucfirst(str_replace('_', ' ', $u->role)) }}</span>
                                </div>
                                @if(auth()->id() === $u->id)
                                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div> -->

                <!-- Light / Dark Theme Switcher Button (All Roles, Persisted in DB) -->
                <button type="button"
                        id="sdThemeSwitchBtn"
                        onclick="window.switchAppColorTheme()"
                        title="Switch Light / Dark Mode"
                        aria-label="Switch Light or Dark Mode"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl text-xs font-bold border transition cursor-pointer shadow-2xs {{ $activeThemeMode === 'dark' ? 'bg-slate-800 text-amber-300 border-slate-700 hover:bg-slate-700' : 'bg-slate-100 text-slate-700 border-slate-200 hover:bg-slate-200' }}">
                    <span class="sd-theme-sun {{ $activeThemeMode === 'dark' ? 'inline-flex' : 'hidden' }} items-center gap-1">
                        <i data-lucide="sun" class="w-3.5 h-3.5 text-amber-400"></i>
                        <span class="hidden md:inline">Light</span>
                    </span>
                    <span class="sd-theme-moon {{ $activeThemeMode === 'dark' ? 'hidden' : 'inline-flex' }} items-center gap-1">
                        <i data-lucide="moon" class="w-3.5 h-3.5 text-[#002e79]"></i>
                        <span class="hidden md:inline">Dark</span>
                    </span>
                </button>

                <!-- Notifications Bell Icon with Live Unread Count -->
                @php
                    $navUnreadCount = $sidebarUnreadNotifs ?? \App\Models\Notification::unreadCountForCurrentContext();
                @endphp
                <a href="{{ route('notifications.index') }}"
                   title="Notifications Inbox"
                   class="relative p-1.5 rounded-lg transition {{ request()->routeIs('notifications.*') ? 'bg-[#eef4ff] text-[#002e79]' : 'text-slate-500 hover:text-[#002e79] hover:bg-slate-100' }}">
                    <i data-lucide="bell" class="w-4 h-4"></i>
                    @if($navUnreadCount > 0)
                        <span class="absolute -top-0.5 -right-0.5 bg-rose-500 text-white text-[9px] font-bold px-1 min-w-[16px] text-center rounded-full leading-tight">
                            {{ $navUnreadCount > 99 ? '99+' : $navUnreadCount }}
                        </span>
                    @endif
                </a>

                <!-- User profile badge pill matching screenshot -->
                <a href="{{ route('profile') }}" class="hidden sm:flex items-center space-x-2 pl-2 border-l border-slate-200">
                    <div class="w-7 h-7 rounded-full bg-emerald-600 text-white font-bold flex items-center justify-center text-[10px]">
                        {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                    </div>
                    <span class="text-xs font-bold text-slate-800 uppercase tracking-tight">{{ auth()->user()->name }}</span>
                </a>

                <!-- Header Action Slot (e.g. + Add Product green button) -->
                @php
                    $permCtx = auth()->user()->resolveRoutePermissionContext();
                    $showHeaderActionSlot = !($permCtx && !auth()->user()->isSuperAdmin() && !auth()->user()->isDairyAdmin() && empty($permCtx['create']));
                @endphp
                @if($showHeaderActionSlot)
                <div>
                    @yield('header_action')
                </div>
                @endif
            </div>
        </header>

        <!-- Flash Messages -->
        <main class="flex-1 p-3 sm:p-5 lg:p-6 min-w-0 max-w-full overflow-x-hidden">
            @if($permCtx && !auth()->user()->isSuperAdmin() && !auth()->user()->isDairyAdmin() && (!$permCtx['create'] || !$permCtx['edit'] || !$permCtx['delete']))
                <div class="mb-4 bg-sky-50 border border-sky-200 text-sky-900 text-xs px-4 py-2.5 rounded-xl flex flex-wrap items-center justify-between gap-2 shadow-2xs">
                    <div class="flex items-center gap-2 font-semibold">
                        <i data-lucide="eye" class="w-4 h-4 text-sky-600 shrink-0"></i>
                        <span>
                            @if(!empty($permCtx['read_only']))
                                View-Only Access ({{ $permCtx['label'] }}) — आप केवल इस डेयरी का डेटा देख सकते हैं, बदलाव या एंट्री की अनुमति नहीं है।
                            @else
                                Limited Permissions ({{ $permCtx['label'] }}):
                                View {{ $permCtx['view'] ? '✓' : '✕' }} ·
                                Create {{ $permCtx['create'] ? '✓' : '✕' }} ·
                                Edit {{ $permCtx['edit'] ? '✓' : '✕' }} ·
                                Delete {{ $permCtx['delete'] ? '✓' : '✕' }}
                            @endif
                        </span>
                    </div>
                </div>
            @endif
            @if(session('success'))
                <div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium px-4 py-3 rounded-xl flex items-center justify-between shadow-sm">
                    <div class="flex items-center space-x-2">
                        <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                    <button onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700">&times;</button>
                </div>
            @endif

            @if(session('error'))
                <div class="mb-4 bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium px-4 py-3 rounded-xl flex items-center justify-between shadow-sm">
                    <div class="flex items-center space-x-2">
                        <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                    <button onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-700">&times;</button>
                </div>
            @endif

            @if($errors->any())
                <div class="mb-4 bg-amber-50 border border-amber-200 text-amber-900 text-xs px-4 py-3 rounded-xl shadow-sm">
                    <div class="flex items-center space-x-2 font-semibold mb-1">
                        <i data-lucide="alert-triangle" class="w-4 h-4 text-amber-600"></i>
                        <span>Please fix the following:</span>
                    </div>
                    <ul class="list-disc list-inside space-y-0.5 text-slate-700">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Page Body -->
            @yield('content')
        </main>
    </div>

    <script>
        lucide.createIcons();

        function filterSidebar(query) {
            query = query.toLowerCase();
            const groups = document.querySelectorAll('#sidebarNav .menu-group');
            groups.forEach(group => {
                const links = group.querySelectorAll('a');
                let hasMatch = false;
                links.forEach(link => {
                    const text = link.innerText.toLowerCase();
                    if (text.includes(query)) {
                        link.style.display = 'flex';
                        hasMatch = true;
                    } else {
                        link.style.display = 'none';
                    }
                });
                group.style.display = (hasMatch || query === '') ? 'block' : 'none';
            });
        }

        // Global Select2 Initializer (Searchable on ALL <select> elements + Alpine x-model sync)
        window.initSelect2 = function(selector, options) {
            if (typeof jQuery === 'undefined' || !jQuery.fn.select2) return;

            const defaultSel = 'select:not(.no-select2):not([data-no-select2]):not([multiple]):not([name="per_page"])';
            $(selector || defaultSel).each(function() {
                const el = this;
                const $this = $(el);

                if ($this.closest('.select2-container').length) return;
                if ($this.hasClass('select2-hidden-accessible')) {
                    if (!selector) return; // Already enhanced during global pass
                    $this.select2('destroy');
                }

                const placeholderText = $this.attr('placeholder') || $this.data('placeholder') || ($this.find('option[value=""]').first().text().trim() || 'Select an option');
                const hasEmptyOption = $this.find('option[value=""]').length > 0;
                const config = Object.assign({
                    width: '100%',
                    placeholder: placeholderText,
                    minimumResultsForSearch: 0,
                    allowClear: !$this.prop('required') && hasEmptyOption,
                }, options || {});

                const modalParent = $this.closest('.fixed, .modal, [role="dialog"]');
                if (modalParent.length) {
                    config.dropdownParent = modalParent;
                }

                $this.select2(config);

                // Bridge Select2 -> native change/input for Alpine x-model and inline onchange
                if (!el.dataset.s2Bridged) {
                    el.dataset.s2Bridged = '1';

                    $this.on('select2:select select2:clear', function() {
                        if (el._s2Syncing) return;
                        el._s2Syncing = true;
                        try {
                            el.dispatchEvent(new Event('input', { bubbles: true }));
                            el.dispatchEvent(new Event('change', { bubbles: true }));
                        } finally {
                            el._s2Syncing = false;
                        }
                    });

                    // Bridge programmatic Alpine x-model el.value updates -> Select2 UI
                    const protoDesc = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');
                    if (protoDesc && protoDesc.set && protoDesc.get) {
                        Object.defineProperty(el, 'value', {
                            configurable: true,
                            get() {
                                return protoDesc.get.call(el);
                            },
                            set(v) {
                                const prev = protoDesc.get.call(el);
                                protoDesc.set.call(el, v);
                                if (!el._s2Syncing && String(prev) !== String(v)) {
                                    el._s2Syncing = true;
                                    try {
                                        $(el).trigger('change.select2');
                                    } finally {
                                        el._s2Syncing = false;
                                    }
                                }
                            }
                        });
                    }
                }
            });
        };

        // Global DD/MM/YY Date Picker Initializer on all <input type="date">
        window.initDatePickers = function(root) {
            if (typeof window.flatpickr !== 'function') return;
            const scope = root || document;
            const inputs = scope.querySelectorAll('input[type="date"]:not(.no-flatpickr):not([data-no-flatpickr]):not(.sr-only):not([readonly]):not([disabled])');

            inputs.forEach(function(el) {
                if (el._flatpickr || el.dataset.fpInit) return;
                el.dataset.fpInit = '1';

                const baseClasses = (el.getAttribute('class') || 'px-3 py-2 text-xs border border-slate-200 rounded-xl bg-white')
                    .replace(/\bsr-only\b/g, '')
                    .trim();

                const fp = window.flatpickr(el, {
                    dateFormat: 'Y-m-d',
                    altInput: true,
                    altFormat: 'd/m/y',
                    allowInput: true,
                    disableMobile: true,
                    altInputClass: baseClasses + ' flatpickr-alt-ddmmyy',
                    onReady: function(selectedDates, dateStr, instance) {
                        if (instance.altInput) {
                            instance.altInput.setAttribute('placeholder', 'DD/MM/YY');
                            if (el.hasAttribute('required')) {
                                instance.altInput.setAttribute('required', 'required');
                            }
                        }
                    },
                    onChange: function(selectedDates, dateStr) {
                        if (el._fpSyncing) return;
                        el._fpSyncing = true;
                        try {
                            el.dispatchEvent(new Event('input', { bubbles: true }));
                            el.dispatchEvent(new Event('change', { bubbles: true }));
                        } finally {
                            el._fpSyncing = false;
                        }
                    }
                });

                // Bridge programmatic Alpine x-model el.value updates -> Flatpickr UI
                const protoDesc = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');
                if (protoDesc && protoDesc.set && protoDesc.get) {
                    Object.defineProperty(el, 'value', {
                        configurable: true,
                        get() {
                            return protoDesc.get.call(el);
                        },
                        set(v) {
                            const prev = protoDesc.get.call(el);
                            protoDesc.set.call(el, v);
                            if (!el._fpSyncing && el._flatpickr && String(prev) !== String(v)) {
                                el._fpSyncing = true;
                                try {
                                    el._flatpickr.setDate(v || null, false);
                                } finally {
                                    el._fpSyncing = false;
                                }
                            }
                        }
                    });
                }
            });
        };

        $(document).ready(function() {
            window.initSelect2();
            window.initDatePickers();

            $(document).on('select2:open', function() {
                setTimeout(function() {
                    const f = document.querySelector('.select2-container--open .select2-search__field');
                    if (f) f.focus();
                }, 10);
            });

            if (typeof window.initSortableTables === 'function') {
                window.initSortableTables();
            }

            // Automatically upgrade dynamically opened modals / Alpine conditional rows
            let domRefreshTimer = null;
            const globalWidgetObserver = new MutationObserver(function(mutations) {
                let needsScan = false;
                for (const m of mutations) {
                    if (m.addedNodes && m.addedNodes.length > 0) {
                        for (const node of m.addedNodes) {
                            if (node.nodeType === 1 && !node.classList.contains('select2-container') && !node.classList.contains('flatpickr-calendar')) {
                                needsScan = true;
                                break;
                            }
                        }
                    }
                    if (needsScan) break;
                }
                if (needsScan) {
                    clearTimeout(domRefreshTimer);
                    domRefreshTimer = setTimeout(function() {
                        window.initSelect2();
                        window.initDatePickers();
                    }, 80);
                }
            });
            globalWidgetObserver.observe(document.body, { childList: true, subtree: true });
        });

        // Universal Table Column Sorting (ASC / DESC) across all tables
        (function() {
            const NON_SORTABLE_HEADERS = new Set([
                '', 'action', 'actions', 'print', 'slip', 'photo', 'image', 'qr', 'options', 'manage', 'view', 'edit', 'delete'
            ]);

            function cleanCellText(td) {
                if (!td) return '';
                const explicit = td.getAttribute('data-sort-value');
                if (explicit !== null && explicit !== undefined) {
                    return explicit.trim();
                }

                const clone = td.cloneNode(true);
                clone.querySelectorAll('script, style, template, [x-cloak]').forEach(el => el.remove());

                const fullText = (clone.textContent || '').replace(/\s+/g, ' ').trim();
                // Strip 1-2 letter avatar initial circles only when accompanied by a name/label
                clone.querySelectorAll('.rounded-full').forEach(el => {
                    const txt = (el.textContent || '').trim();
                    if (/^[A-Za-z]{1,2}$/.test(txt) && fullText.length > txt.length) {
                        el.remove();
                    }
                });

                let raw = (clone.textContent || '').replace(/\s+/g, ' ').trim();
                // Strip leading emojis/symbols (e.g. ☀️, 🌙, 🐄, 🐃, 🥛, •)
                raw = raw.replace(/^[^\w\d₹\-\+\(\.]+\s*/u, '').trim();
                return raw;
            }

            function parseSortToken(val) {
                if (!val || val === '—' || val === '-' || val.toLowerCase() === 'n/a') {
                    return { type: 'empty', value: null };
                }

                // 1. Check DD/MM/YY or DD/MM/YYYY (with optional time)
                const dmyMatch = val.match(/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{2}|\d{4})(?:\s+(\d{1,2}):(\d{2})(?:\s*(AM|PM))?)?/i);
                if (dmyMatch) {
                    const day = parseInt(dmyMatch[1], 10);
                    const month = parseInt(dmyMatch[2], 10) - 1;
                    const yrRaw = parseInt(dmyMatch[3], 10);
                    const year = dmyMatch[3].length === 2 ? (2000 + yrRaw) : yrRaw;
                    let hours = dmyMatch[4] ? parseInt(dmyMatch[4], 10) : 0;
                    const mins = dmyMatch[5] ? parseInt(dmyMatch[5], 10) : 0;
                    const ampm = (dmyMatch[6] || '').toUpperCase();
                    if (ampm === 'PM' && hours < 12) hours += 12;
                    if (ampm === 'AM' && hours === 12) hours = 0;
                    const ts = new Date(year, month, day, hours, mins).getTime();
                    if (!isNaN(ts)) {
                        return { type: 'number', value: ts };
                    }
                }

                // 2. Check YYYY-MM-DD
                if (/^\d{4}-\d{2}-\d{2}/.test(val)) {
                    const ts = Date.parse(val);
                    if (!isNaN(ts)) {
                        return { type: 'number', value: ts };
                    }
                }

                // 3. Check Date with month name e.g. "12 Oct 2026" or "12 Oct, 2026"
                if (/^\d{1,2}\s+[A-Za-z]{3},?\s+\d{4}/.test(val)) {
                    const ts = Date.parse(val);
                    if (!isNaN(ts)) {
                        return { type: 'number', value: ts };
                    }
                }

                // 4. Check numeric / currency / percentage / quantity (e.g., "₹ 2,746.80", "10.00 L", "4.20%", "-450.00")
                const numCleaned = val
                    .replace(/₹|Rs\.?|INR|,/gi, '')
                    .replace(/\b(ltr\.?|liters?|l|kg|gm|ml|pcs|nos|days?|hrs?|min)\b/gi, '')
                    .replace(/[%+]/g, '')
                    .replace(/\/[a-zA-Z]+/g, '')
                    .trim();

                if (/^-?\d+(\.\d+)?$/.test(numCleaned)) {
                    const num = parseFloat(numCleaned);
                    if (!isNaN(num)) {
                        return { type: 'number', value: num };
                    }
                }

                // 5. Fallback to natural string comparison (handles FAR-101, FAR-104, names, etc.)
                return { type: 'string', value: val.toLowerCase() };
            }

            function isCompanionDetailRow(tr) {
                const firstTd = tr.querySelector('td');
                const hasColspan = firstTd && parseInt(firstTd.getAttribute('colspan') || '1', 10) > 1;
                if (!hasColspan) return false;
                return tr.hasAttribute('x-show') ||
                       tr.hasAttribute('x-cloak') ||
                       tr.style.display === 'none' ||
                       (tr.id && (tr.id.includes('detail') || tr.id.includes('edit')));
            }

            function isPinnedBottomRow(tr) {
                const firstTd = tr.querySelector('td');
                if (!firstTd) return true;
                const colspan = parseInt(firstTd.getAttribute('colspan') || '1', 10);
                if (colspan > 1 && !isCompanionDetailRow(tr)) {
                    return true;
                }
                const firstText = (firstTd.innerText || firstTd.textContent || '').trim().toLowerCase();
                if (/^(total|grand total|sub\s*total)\b/.test(firstText)) {
                    return true;
                }
                return false;
            }

            function sortTableByColumn(table, th, colIndex) {
                const tbody = table.tBodies && table.tBodies[0];
                if (!tbody) return;

                const currentDir = th.getAttribute('data-sort-dir');
                const nextDir = currentDir === 'asc' ? 'desc' : 'asc';

                // Reset all headers in this thead
                const thead = th.closest('thead');
                if (thead) {
                    thead.querySelectorAll('th.sd-sortable-th').forEach(header => {
                        header.removeAttribute('data-sort-dir');
                        const icon = header.querySelector('.sd-sort-icon');
                        if (icon) icon.textContent = '⇅';
                    });
                }

                th.setAttribute('data-sort-dir', nextDir);
                const activeIcon = th.querySelector('.sd-sort-icon');
                if (activeIcon) {
                    activeIcon.textContent = nextDir === 'asc' ? '▲' : '▼';
                }

                // Group rows: keep companion detail rows attached to their main row, and keep pinned rows at the bottom
                const allRows = Array.from(tbody.querySelectorAll(':scope > tr'));
                if (allRows.length <= 1) return;

                const sortableGroups = [];
                const pinnedRows = [];

                for (let i = 0; i < allRows.length; i++) {
                    const row = allRows[i];
                    if (isCompanionDetailRow(row)) {
                        if (sortableGroups.length > 0) {
                            sortableGroups[sortableGroups.length - 1].rows.push(row);
                        } else {
                            pinnedRows.push(row);
                        }
                    } else if (isPinnedBottomRow(row)) {
                        pinnedRows.push(row);
                    } else {
                        const cell = row.children[colIndex];
                        const rawVal = cleanCellText(cell);
                        const token = parseSortToken(rawVal);
                        sortableGroups.push({
                            rows: [row],
                            token: token,
                            raw: rawVal,
                            origIndex: i
                        });
                    }
                }

                if (sortableGroups.length <= 1) return;

                sortableGroups.sort((a, b) => {
                    // Always push empty cells to the bottom
                    if (a.token.type === 'empty' && b.token.type === 'empty') return a.origIndex - b.origIndex;
                    if (a.token.type === 'empty') return 1;
                    if (b.token.type === 'empty') return -1;

                    let cmp = 0;
                    if (a.token.type === 'number' && b.token.type === 'number') {
                        cmp = a.token.value - b.token.value;
                    } else {
                        cmp = String(a.raw).localeCompare(String(b.raw), undefined, { numeric: true, sensitivity: 'base' });
                    }

                    if (cmp === 0) {
                        return a.origIndex - b.origIndex;
                    }
                    return nextDir === 'asc' ? cmp : -cmp;
                });

                const frag = document.createDocumentFragment();
                sortableGroups.forEach(group => {
                    group.rows.forEach(r => frag.appendChild(r));
                });
                pinnedRows.forEach(r => frag.appendChild(r));
                tbody.appendChild(frag);
            }

            window.initSortableTables = function(root = document) {
                const tables = root.querySelectorAll('table');
                tables.forEach(table => {
                    if (table.getAttribute('data-no-sort') === 'true') return;
                    const thead = table.querySelector('thead');
                    const tbody = table.querySelector('tbody');
                    if (!thead || !tbody) return;

                    const headerRows = thead.querySelectorAll('tr');
                    if (!headerRows.length) return;
                    const headerRow = headerRows[headerRows.length - 1];
                    const ths = Array.from(headerRow.children).filter(el => el.tagName === 'TH');

                    ths.forEach((th, idx) => {
                        if (th.classList.contains('sd-sortable-th') || th.getAttribute('data-no-sort') === 'true') {
                            return;
                        }
                        if (th.querySelector('input, select, button')) {
                            return;
                        }
                        const label = (th.innerText || th.textContent || '').replace(/\s+/g, ' ').trim().toLowerCase();
                        if (NON_SORTABLE_HEADERS.has(label)) {
                            return;
                        }

                        th.classList.add('sd-sortable-th');
                        th.setAttribute('data-col-index', idx);
                        if (!th.getAttribute('title')) {
                            th.setAttribute('title', 'Click to sort Asc / Desc');
                        }

                        const icon = document.createElement('span');
                        icon.className = 'sd-sort-icon';
                        icon.setAttribute('aria-hidden', 'true');
                        icon.textContent = '⇅';
                        th.appendChild(icon);
                    });
                });
            };

            // Delegated click listener for all sortable table headers
            document.addEventListener('click', function(e) {
                const th = e.target.closest('th.sd-sortable-th');
                if (!th) return;
                if (e.target.closest('a, button, input, select')) return;

                const table = th.closest('table');
                if (!table) return;

                const tr = th.parentElement;
                const ths = Array.from(tr.children).filter(el => el.tagName === 'TH');
                const colIndex = ths.indexOf(th);
                if (colIndex === -1) return;

                sortTableByColumn(table, th, colIndex);
            });

            // Observe DOM changes so dynamically added tables also become sortable
            document.addEventListener('DOMContentLoaded', function() {
                window.initSortableTables();
                const mainContent = document.getElementById('app-main-content') || document.body;
                if (window.MutationObserver && mainContent) {
                    let timer = null;
                    const observer = new MutationObserver(() => {
                        if (timer) clearTimeout(timer);
                        timer = setTimeout(() => window.initSortableTables(mainContent), 150);
                    });
                    observer.observe(mainContent, { childList: true, subtree: true });
                }
            });
        })();

        // Progressive Web App (PWA) Service Worker Registration & Install Prompt
        (function() {
            let deferredPwaPrompt = null;
            const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;

            function updateInstallButtonVisibility() {
                const btn = document.getElementById('pwa-install-btn');
                if (!btn) return;
                if (window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true) {
                    btn.classList.add('hidden');
                    btn.classList.remove('inline-flex');
                } else {
                    btn.classList.remove('hidden');
                    btn.classList.add('inline-flex');
                }
            }

            if ('serviceWorker' in navigator) {
                window.addEventListener('load', function() {
                    navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(function() {});
                });
            }

            window.addEventListener('DOMContentLoaded', updateInstallButtonVisibility);

            window.addEventListener('beforeinstallprompt', function(e) {
                e.preventDefault();
                deferredPwaPrompt = e;
                updateInstallButtonVisibility();
            });

            window.addEventListener('appinstalled', function() {
                deferredPwaPrompt = null;
                updateInstallButtonVisibility();
                const modal = document.getElementById('pwa-install-guide-modal');
                if (modal) modal.classList.add('hidden');
            });

            window.triggerPwaInstall = async function() {
                if (deferredPwaPrompt) {
                    deferredPwaPrompt.prompt();
                    const { outcome } = await deferredPwaPrompt.userChoice;
                    if (outcome === 'accepted') {
                        deferredPwaPrompt = null;
                    }
                    return;
                }
                const modal = document.getElementById('pwa-install-guide-modal');
                if (modal) {
                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                }
            };

            window.closePwaInstallModal = function() {
                const modal = document.getElementById('pwa-install-guide-modal');
                if (modal) {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                }
            };
        })();
    </script>

    <!-- PWA Install Guide Modal (Fallback for iOS Safari / Manual Browser Install) -->
    <div id="pwa-install-guide-modal"
         onclick="if (event.target === this) window.closePwaInstallModal()"
         class="hidden fixed inset-0 z-[99999] items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-md overflow-hidden">
            <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <img src="{{ asset('icons/icon-192x192.png') }}" alt="SmartDairyWala" class="w-7 h-7 rounded-lg border border-slate-200 object-contain bg-white">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 leading-tight">Install SmartDairyWala App</h3>
                        <p class="text-[10px] text-slate-500">Use as a standalone desktop or mobile app</p>
                    </div>
                </div>
                <button type="button" onclick="window.closePwaInstallModal()" class="text-slate-400 hover:text-slate-700 p-1">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div class="p-5 space-y-3 text-xs text-slate-600">
                <div class="p-3 rounded-xl bg-emerald-50/70 border border-emerald-200/80 space-y-1">
                    <p class="font-bold text-[#002e79] flex items-center gap-1.5">
                        <span>💻</span> Desktop (Chrome / Edge)
                    </p>
                    <p class="text-[11px] text-slate-600 leading-relaxed">
                        Click the <strong>Install icon</strong> (<span class="font-mono text-[10px] px-1 py-0.5 bg-white border border-slate-200 rounded">⊕</span> or computer icon) on the right side of your browser's address bar, or open the browser menu (<strong>⋮</strong>) &rarr; <strong>Save and share / Cast, save, and share</strong> &rarr; <strong>Install page as app</strong>.
                    </p>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1">
                    <p class="font-bold text-slate-800 flex items-center gap-1.5">
                        <span>📱</span> Android (Chrome)
                    </p>
                    <p class="text-[11px] text-slate-600 leading-relaxed">
                        Tap the browser menu (<strong>⋮</strong>) in the top-right corner and select <strong>Add to Home screen</strong> or <strong>Install app</strong>.
                    </p>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1">
                    <p class="font-bold text-slate-800 flex items-center gap-1.5">
                        <span>🍏</span> iPhone / iPad (Safari)
                    </p>
                    <p class="text-[11px] text-slate-600 leading-relaxed">
                        Tap the <strong>Share</strong> button at the bottom of Safari and select <strong>Add to Home Screen</strong>.
                    </p>
                </div>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-200 flex justify-end">
                <button type="button" onclick="window.closePwaInstallModal()" class="px-4 py-1.5 bg-[#002e79] hover:bg-[#001f52] text-white text-xs font-semibold rounded-lg transition cursor-pointer">
                    Got it
                </button>
            </div>
        </div>
    </div>

    @if($permCtx && !auth()->user()->isSuperAdmin() && !auth()->user()->isDairyAdmin() && (!$permCtx['create'] || !$permCtx['edit'] || !$permCtx['delete']))
    <script>
        (function () {
            const perms = @json($permCtx);
            const mainEl = document.querySelector('main');
            if (!mainEl) return;

            const isActionMatch = (el, regex) => {
                const txt = ((el.innerText || el.textContent || '') + ' ' + (el.getAttribute('title') || '') + ' ' + (el.getAttribute('aria-label') || '')).trim();
                return regex.test(txt);
            };

            function enforceDomPermissions() {
                if (!perms.create) {
                    mainEl.querySelectorAll('form').forEach(form => {
                        const method = (form.getAttribute('method') || 'GET').toUpperCase();
                        const override = (form.querySelector('input[name="_method"]')?.value || '').toUpperCase();
                        const action = (form.getAttribute('action') || '').toLowerCase();
                        if (method === 'POST' && !override && !action.includes('logout') && !action.includes('filter')) {
                            form.style.display = 'none';
                        }
                    });
                    mainEl.querySelectorAll('a, button').forEach(el => {
                        if (el.closest('nav') || el.closest('.pagination') || isActionMatch(el, /\b(print|export|pdf|excel|csv|filter|search|reset|back|close|cancel|refresh|view|show|passbook|ledger|slip)\b/i)) {
                            return;
                        }
                        const href = (el.getAttribute('href') || '').toLowerCase();
                        const clickAttr = (el.getAttribute('onclick') || el.getAttribute('@click') || '').toLowerCase();
                        if (href.includes('/create') || clickAttr.includes('openadd') || clickAttr.includes('open_create') || clickAttr.includes('createmodal') || isActionMatch(el, /^(\+|add\b|new\b|create\b|import\b|generate\b|quick intake\b|record\b|save\b|submit\b|mark\b)/i)) {
                            el.style.display = 'none';
                        }
                    });
                }

                if (!perms.edit) {
                    mainEl.querySelectorAll('form').forEach(form => {
                        const override = (form.querySelector('input[name="_method"]')?.value || '').toUpperCase();
                        if (override === 'PUT' || override === 'PATCH') {
                            form.style.display = 'none';
                        }
                    });
                    mainEl.querySelectorAll('a, button').forEach(el => {
                        if (isActionMatch(el, /\b(print|export|filter|search|view|show|passbook)\b/i)) return;
                        const href = (el.getAttribute('href') || '').toLowerCase();
                        const clickAttr = (el.getAttribute('onclick') || el.getAttribute('@click') || '').toLowerCase();
                        if (href.includes('/edit') || clickAttr.includes('edit') || clickAttr.includes('toggle') || isActionMatch(el, /\b(edit|update|modify)\b/i)) {
                            el.style.display = 'none';
                        }
                    });
                }

                if (!perms.delete) {
                    mainEl.querySelectorAll('form').forEach(form => {
                        const override = (form.querySelector('input[name="_method"]')?.value || '').toUpperCase();
                        if (override === 'DELETE') {
                            form.style.display = 'none';
                        }
                    });
                    mainEl.querySelectorAll('a, button').forEach(el => {
                        const clickAttr = (el.getAttribute('onclick') || el.getAttribute('@click') || '').toLowerCase();
                        if (clickAttr.includes('delete') || clickAttr.includes('remove') || isActionMatch(el, /\b(delete|remove)\b/i)) {
                            el.style.display = 'none';
                        }
                    });
                }
            }

            document.addEventListener('DOMContentLoaded', enforceDomPermissions);
            if (document.readyState !== 'loading') enforceDomPermissions();
        })();
    </script>
    @endif

    <script>
        window.switchAppColorTheme = function() {
            const html = document.documentElement;
            const currentlyDark = html.classList.contains('dark');
            const nextMode = currentlyDark ? 'light' : 'dark';

            html.classList.toggle('dark', nextMode === 'dark');
            html.setAttribute('data-theme', nextMode);

            const meta = document.getElementById('sdThemeColorMeta');
            if (meta) {
                meta.setAttribute('content', nextMode === 'dark' ? '#0f172a' : '#002e79');
            }

            const btn = document.getElementById('sdThemeSwitchBtn');
            if (btn) {
                const sunEl = btn.querySelector('.sd-theme-sun');
                const moonEl = btn.querySelector('.sd-theme-moon');
                if (nextMode === 'dark') {
                    if (sunEl) { sunEl.classList.remove('hidden'); sunEl.classList.add('inline-flex'); }
                    if (moonEl) { moonEl.classList.add('hidden'); moonEl.classList.remove('inline-flex'); }
                } else {
                    if (sunEl) { sunEl.classList.add('hidden'); sunEl.classList.remove('inline-flex'); }
                    if (moonEl) { moonEl.classList.remove('hidden'); moonEl.classList.add('inline-flex'); }
                }
            }

            try {
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                fetch('{{ route('theme.toggle') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token
                    },
                    body: JSON.stringify({ theme_mode: nextMode })
                }).catch(function() {});
            } catch (e) {}
        };
    </script>

    @stack('scripts')
</body>
</html>
