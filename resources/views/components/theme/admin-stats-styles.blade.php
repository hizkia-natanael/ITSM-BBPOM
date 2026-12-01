<style>
/* Interactive KPI Stat Cards (Opsi 1: Elevation + Semantic Hover + Micro-Cue) */
a.fi-wi-stats-overview-stat.bbpom-clickable-stat {
    position: relative !important;
    cursor: pointer !important;
    text-decoration: none !important;
    border: 1px solid rgba(226, 232, 240, 0.9) !important;
    border-radius: 1rem !important;
    background-color: #ffffff !important;
    box-shadow: 0 1px 3px 0 rgba(15, 23, 42, 0.04), 0 1px 2px -1px rgba(15, 23, 42, 0.03) !important;
    transition: transform 0.2s cubic-bezier(0.16, 1, 0.3, 1),
        box-shadow 0.2s cubic-bezier(0.16, 1, 0.3, 1),
        border-color 0.2s ease,
        background-color 0.2s ease !important;
}

a.fi-wi-stats-overview-stat.bbpom-clickable-stat .fi-wi-stats-overview-stat-label-ctn {
    padding-right: 1.5rem !important;
}

a.fi-wi-stats-overview-stat.bbpom-clickable-stat .fi-wi-stats-overview-stat-value {
    font-variant-numeric: tabular-nums !important;
}

a.fi-wi-stats-overview-stat.bbpom-clickable-stat::after {
    content: "" !important;
    position: absolute !important;
    top: 1rem !important;
    right: 1rem !important;
    width: 1rem !important;
    height: 1rem !important;
    background-color: #94a3b8 !important;
    opacity: 0.72 !important;
    pointer-events: none !important;
    -webkit-mask: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2.25' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M7 17L17 7'/%3E%3Cpath d='M8 7h9v9'/%3E%3C/svg%3E") center / contain no-repeat !important;
    mask: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2.25' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M7 17L17 7'/%3E%3Cpath d='M8 7h9v9'/%3E%3C/svg%3E") center / contain no-repeat !important;
    transition: transform 0.2s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.2s ease, background-color 0.2s ease !important;
}

a.fi-wi-stats-overview-stat.bbpom-clickable-stat:hover {
    transform: translateY(-2px) !important;
    box-shadow: 0 10px 20px -6px rgba(15, 23, 42, 0.1), 0 4px 8px -4px rgba(15, 23, 42, 0.06) !important;
    border-color: rgba(5, 150, 105, 0.4) !important;
    background-color: #fcfefd !important;
}

a.fi-wi-stats-overview-stat.bbpom-clickable-stat:hover::after {
    opacity: 1 !important;
    transform: translate(2px, -2px) !important;
    background-color: #047857 !important;
}

a.fi-wi-stats-overview-stat.bbpom-clickable-stat:active {
    transform: translateY(0) !important;
}

a.fi-wi-stats-overview-stat.bbpom-clickable-stat:focus-visible {
    outline: 2px solid #059669 !important;
    outline-offset: 2px !important;
}

/* Semantic Hover Tints per Status */
a.fi-wi-stats-overview-stat.bbpom-stat-pending:hover {
    border-color: rgba(217, 119, 6, 0.45) !important;
    background-color: #fffdf7 !important;
}
a.fi-wi-stats-overview-stat.bbpom-stat-pending:hover::after {
    background-color: #b45309 !important;
}

a.fi-wi-stats-overview-stat.bbpom-stat-diproses:hover {
    border-color: rgba(2, 132, 199, 0.45) !important;
    background-color: #f8fbff !important;
}
a.fi-wi-stats-overview-stat.bbpom-stat-diproses:hover::after {
    background-color: #0369a1 !important;
}

a.fi-wi-stats-overview-stat.bbpom-stat-ditolak:hover {
    border-color: rgba(225, 29, 72, 0.42) !important;
    background-color: #fffafa !important;
}
a.fi-wi-stats-overview-stat.bbpom-stat-ditolak:hover::after {
    background-color: #be123c !important;
}
</style>
