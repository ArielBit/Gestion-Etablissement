
<style>
    .edt-poster {
        background-color: #ece6db;
        border-radius: 12px;
        padding: 24px 28px;
        border: 1px solid #dcd3c4;
        box-shadow: 0 6px 20px rgba(37, 8, 110, 0.08);
        font-family: 'Trebuchet MS', 'Segoe UI', sans-serif;
        color: #25086e;
    }

    .edt-admin-bar {
        background: #ffffff;
        border-radius: 8px;
        padding: 12px 16px;
        margin-bottom: 18px;
        border: 1px solid #dfd7c8;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }

    .edt-top-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 16px;
        margin-bottom: 10px;
        flex-wrap: wrap;
    }
    .edt-meta-box {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 20px;
        font-weight: 700;
        color: #25086e;
    }
    .edt-pill-badge {
        display: inline-block;
        min-width: 110px;
        text-align: center;
        padding: 6px 14px;
        border-radius: 14px;
        border: 2px dashed #7a68a6;
        background: #f6f2ea;
        font-size: 15px;
        font-weight: 800;
        color: #25086e;
    }
    .edt-hero-zone {
        text-align: center;
        margin-bottom: 18px;
    }
    .edt-annee-tag {
        font-size: 18px;
        font-weight: 800;
        color: #25086e;
        letter-spacing: 0.5px;
        margin-bottom: 2px;
    }
    .edt-main-title {
        display: inline-block;
        font-size: 40px;
        font-weight: 900;
        color: #fff8ea;
        background: #25086e;
        padding: 4px 26px;
        border-radius: 26px;
        letter-spacing: 0.5px;
        box-shadow: 0 4px 0 #b8a9d9;
    }

    .edt-table-modern {
        width: 100%;
        border-collapse: separate;
        border-spacing: 4px;
        table-layout: fixed;
    }
    .edt-table-modern thead th {
        background-color: #25086e;
        color: #ffffff;
        text-align: center;
        font-size: 16px;
        font-weight: 800;
        padding: 11px 8px;
        border-radius: 6px;
        letter-spacing: 0.4px;
    }
    .edt-table-modern thead th.th-corner {
        width: 125px;
    }

    .edt-table-modern tbody td.td-time {
        background-color: #f6f2ea;
        color: #25086e;
        font-weight: 800;
        font-size: 12.5px;
        text-align: center;
        vertical-align: middle;
        border-radius: 6px;
        padding: 8px 6px;
        border: 1px solid #e2d9c8;
    }

    .edt-table-modern tbody td.edt-slot {
        background-color: #faf7f2;
        border-radius: 6px;
        border: 1px solid #e5ddd0;
        vertical-align: middle;
        padding: 6px;
        height: 86px;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .edt-table-modern tbody td.edt-slot:hover {
        background-color: #ffffff;
        border-color: #25086e;
        box-shadow: inset 0 0 0 2px #25086e;
    }
    .edt-table-modern tbody td.edt-slot.edt-readonly {
        cursor: default;
    }
    .edt-table-modern tbody td.edt-slot.edt-readonly:hover {
        background-color: #faf7f2;
        border-color: #e5ddd0;
        box-shadow: none;
    }

    .edt-table-modern tbody tr.row-pause-banner td.banner-full {
        background: linear-gradient(90deg, #ffe9b3 0%, #fff4d6 50%, #ffe9b3 100%);
        color: #25086e;
        font-weight: 900;
        font-size: 14px;
        letter-spacing: 2.5px;
        text-align: center;
        vertical-align: middle;
        border-radius: 6px;
        border: 1px solid #e6c57a;
        padding: 10px 8px;
    }
    .edt-table-modern tbody tr.row-fin-banner td.banner-full {
        background: linear-gradient(90deg, #ffd6dc 0%, #ffe8ec 50%, #ffd6dc 100%);
        color: #6b0f2b;
        font-weight: 900;
        font-size: 14px;
        letter-spacing: 2px;
        text-align: center;
        vertical-align: middle;
        border-radius: 6px;
        border: 1px solid #e5a3b0;
        padding: 10px 8px;
    }

    .cours-tile {
        border-radius: 6px;
        padding: 6px 8px;
        margin-bottom: 5px;
        text-align: center;
        color: #25086e;
        box-shadow: 0 1px 3px rgba(37, 8, 110, 0.08);
        transition: transform 0.12s ease;
    }
    .cours-tile:last-child {
        margin-bottom: 0;
    }
    .cours-tile:hover {
        transform: translateY(-1px);
    }
    .cours-tile-titre {
        font-weight: 800;
        font-size: 12.5px;
        line-height: 1.25;
    }
    .cours-tile-detail {
        font-weight: 700;
        font-size: 11.5px;
        line-height: 1.25;
        margin-top: 2px;
    }
    .cours-tile-service {
        font-weight: 800;
        font-size: 11px;
        line-height: 1.2;
        margin-top: 2px;
        opacity: 0.9;
    }

    .slot-plus {
        display: flex;
        align-items: center;
        justify-content: center;
        height: 100%;
        color: #b7abc9;
        font-size: 16px;
    }
    .edt-table-modern tbody td.edt-slot:hover .slot-plus {
        color: #25086e;
    }

    .edt-footer-legend {
        margin-top: 16px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 14px;
        font-size: 16px;
        font-weight: 700;
        color: #25086e;
    }
    .edt-stage-line {
        flex: 1;
        min-width: 240px;
        border-bottom: 2px dotted #25086e;
        padding-bottom: 2px;
        margin-left: 8px;
        font-weight: 600;
        font-size: 14px;
    }
    .edt-legend-items {
        display: flex;
        align-items: center;
        gap: 18px;
        font-size: 15px;
        font-weight: 700;
    }
</style>