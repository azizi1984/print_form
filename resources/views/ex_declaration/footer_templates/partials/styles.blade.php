<style>
    .design-workspace {
        display: flex;
        gap: 24px;
        margin-top: 15px;
    }

    .designer-container {
        flex: 1;
        background: #ffffff;
        padding: 20px;
        border-radius: 12px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        border: 1px solid #e2e8f0;
    }

    .design-sheet-wrapper {
        width: 100%;
        overflow-x: auto;
    }

    #design-table-layout {
        display: grid;
        grid-template-columns: 12.5% 30% 25% 15% 17.5%;
        grid-template-rows: 42px 42px 52px 34px 44px 44px;
        background: #ffffff;
        border: 2px solid #000000 !important;
        border-radius: 2px;
        overflow: hidden;
        width: 100%;
        min-width: 900px;
        transition: all 0.2s ease;
    }

    .grid-cell {
        box-sizing: border-box;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 13px;
        color: #000000;
        cursor: pointer;
        transition: background-color 0.15s, box-shadow 0.15s;
        user-select: none;
        position: relative;
        background-color: #ffffff;
        padding: 4px 8px;
        text-align: center;
    }

    .grid-cell.cell-static {
        cursor: default;
    }

    .grid-cell:not(.cell-static):hover {
        background-color: rgba(85, 110, 230, 0.08);
    }

    .grid-cell.active {
        background-color: rgba(85, 110, 230, 0.15);
        box-shadow: inset 0 0 0 2px #556ee6;
        font-weight: bold;
    }

    .cell-last {
        background-color: #f8f9fa;
        cursor: not-allowed;
    }

    .cell-filled {
        background-color: rgba(52, 195, 143, 0.08);
        color: #000000;
        box-shadow: inset 0 0 0 1.5px #34c38f;
    }

    /* Official Customs Footer Borders & Typography */
    .footer-box-border {
        border: 1px solid #000000;
    }

    .footer-total-double-line {
        border-left: 1px solid #000000;
        border-top: 1px solid #000000;
        border-bottom: 1px solid #000000;
        position: relative;
        z-index: 2;
    }

    .footer-total-double-line::after {
        content: "";
        position: absolute;
        left: 0;
        right: 0;
        bottom: -5px;
        height: 1px;
        background-color: #000000;
        pointer-events: none;
    }

    .footer-stamp-box {
        border-top: 1px solid #000000;
        border-right: 1px solid #000000;
        flex-direction: column;
        justify-content: space-between;
        padding: 6px 4px;
    }

    .footer-stamp-label {
        font-size: 12px;
        color: #1f2937;
        font-weight: 500;
        line-height: 1.2;
        pointer-events: none;
        user-select: none;
    }

    .footer-cert-text {
        font-size: 12.5px;
        color: #1f2937;
        font-weight: 500;
        line-height: 1.45;
        text-align: center;
        pointer-events: none;
        user-select: none;
    }

    .footer-sign-label {
        font-size: 12px;
        color: #1f2937;
        font-weight: 500;
        white-space: nowrap;
        pointer-events: none;
        user-select: none;
        padding-right: 6px;
        padding-bottom: 4px;
    }

    .footer-sign-line-cell {
        align-items: flex-end;
        padding-bottom: 6px;
        padding-left: 4px;
        padding-right: 14px;
    }

    .footer-sign-line {
        position: absolute;
        left: 4px;
        right: 14px;
        bottom: 10px;
        border-bottom: 1.5px solid #c2b59b;
        pointer-events: none;
    }

    .footer-total-label {
        font-size: 12.5px;
        color: #1f2937;
        font-weight: 500;
        white-space: nowrap;
        pointer-events: none;
        user-select: none;
    }

    .cell-info-popover {
        position: absolute;
        font-size: 9.5px;
        top: 2px;
        left: 6px;
        color: #6c757d;
        white-space: pre-wrap;
        line-height: 1.15;
        pointer-events: none;
        text-align: left;
    }

    .target-plus {
        position: absolute;
        cursor: pointer;
        z-index: 10;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 16px;
        height: 16px;
        border-radius: 50%;
        background-color: #198754;
        color: #ffffff;
        border: 1px solid #146c43;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.15);
        transition: transform 0.2s ease-in-out, background-color 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
    }

    .target-plus::before {
        content: "+";
        font-size: 13px;
        font-weight: bold;
        line-height: 1;
        margin-top: -1px;
    }

    .target-plus:hover {
        background-color: #157347;
        transform: scale(1.2);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.25);
    }

    .target-plus.pos-bottom-left {
        top: calc(50% - 8px);
        left: 8px;
    }

    .target-plus.pos-bottom-right {
        top: calc(50% - 8px);
        right: 8px;
    }

    .target-plus.pos-top-left {
        top: 6px;
        left: 8px;
    }

    .target-plus.pos-top-right {
        top: 6px;
        right: 8px;
    }

    .target-plus.pos-inline {
        position: relative;
        display: inline-flex;
        vertical-align: middle;
        margin-left: 8px;
        top: -1px;
    }

    .target-plus.pos-center {
        left: calc(50% - 8px);
        top: calc(50% - 8px);
    }

    /* Sidebar panel styling */
    .sidebar-panel {
        width: 320px;
        background: #ffffff;
        padding: 20px;
        border-radius: 12px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        border: 1px solid #e2e8f0;
        display: flex;
        flex-direction: column;
    }

    .field-list {
        margin-top: 10px;
        flex: 1;
        overflow-y: auto;
        max-height: 520px;
    }

    .field-item {
        padding: 6px 10px;
        background: #f8f9fa;
        border: 1px solid #e9ecef;
        border-radius: 6px;
        margin-bottom: 5px;
        cursor: grab;
        font-size: 11.5px;
        font-weight: 500;
        display: flex;
        align-items: center;
        justify-content: space-between;
        transition: all 0.2s;
    }

    .field-item:active {
        cursor: grabbing;
    }

    .field-item:hover {
        background: #556ee6;
        color: #ffffff;
        border-color: #556ee6;
        transform: translateY(-1px);
    }

    .field-item i {
        font-size: 14px;
    }

    .dimension-info-badge {
        background: #e1e6fc;
        color: #556ee6;
        padding: 6px 12px;
        border-radius: 6px;
        font-weight: bold;
        font-size: 12px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .position-center {
        left: 0;
        right: 0;
        text-align: center;
    }

    .tp-badge {
        background-color: #34c38f;
        border: 1px solid #2ca579;
        border-radius: 4px;
        padding: 2px 6px;
        font-size: 10.5px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        color: #ffffff;
        font-weight: bold;
        white-space: nowrap;
        vertical-align: middle;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    }

    .tp-badge-label {
        color: #ffffff;
        font-weight: bold;
    }

    .tp-badge-delete {
        color: #ff3d60;
        cursor: pointer;
        font-size: 12px;
        font-weight: bold;
        display: inline-flex;
        align-items: center;
        transition: color 0.15s;
    }

    .tp-badge-delete:hover {
        color: #ff1f48;
    }

    .tp-badge-concat {
        background-color: #6366f1;
        border-color: #4f46e5;
        color: #ffffff;
    }

    .tp-badge-concat .tp-badge-label {
        cursor: pointer;
    }

    .custom-str-field-option:hover {
        background-color: #eef2ff;
        border-color: #6366f1 !important;
    }

    .custom-str-chip {
        background-color: #6366f1;
        color: #ffffff;
        border-radius: 999px;
        padding: 3px 10px;
        font-size: 11.5px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .custom-str-chip .btn-remove-chip {
        cursor: pointer;
        opacity: 0.85;
        font-size: 12px;
    }

    .custom-str-chip .btn-remove-chip:hover {
        opacity: 1;
        color: #fecdd3;
    }

    .tp-badge-sum {
        background-color: #059669;
        border-color: #047857;
        color: #ffffff;
    }

    .tp-badge-sum .tp-badge-label {
        cursor: pointer;
    }

    .custom-sum-field-option:hover {
        background-color: #ecfdf5;
        border-color: #059669 !important;
    }

    .custom-sum-chip {
        background-color: #059669;
        color: #ffffff;
        border-radius: 999px;
        padding: 3px 10px;
        font-size: 11.5px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .custom-sum-chip .btn-remove-sum-chip {
        cursor: pointer;
        opacity: 0.85;
        font-size: 12px;
    }

    .custom-sum-chip .btn-remove-sum-chip:hover {
        opacity: 1;
        color: #fecdd3;
    }

    .grid-cell.drag-over {
        background-color: rgba(85, 110, 230, 0.15) !important;
        border: 2px dashed #556ee6 !important;
    }

    .target-plus.drag-over {
        transform: scale(1.3);
        background-color: #157347 !important;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.3) !important;
    }

    /* Read-only mode */
    .readonly-mode .target-plus,
    .readonly-mode .tp-badge-delete {
        display: none !important;
    }
    .readonly-mode .grid-cell {
        cursor: default;
    }

    /* Preview mode styles */
    .preview-mode .target-plus {
        display: none !important;
    }
    .preview-mode .cell-info-popover {
        opacity: 0.45;
    }
    .preview-mode .grid-cell {
        cursor: default;
    }
    .preview-mode .grid-cell:hover {
        background-color: #ffffff !important;
    }
    .preview-mode .cell-filled {
        background-color: #ffffff !important;
        box-shadow: none !important;
    }
    .preview-value {
        font-family: 'Courier New', Courier, monospace;
        font-weight: 700;
        font-size: 12px;
        color: #0b1a30;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        display: inline-block;
        max-width: 100%;
        letter-spacing: 0.3px;
    }

    .mode-btn-active {
        background-color: #4f46e5 !important;
        color: #ffffff !important;
        border-color: #4f46e5 !important;
    }
</style>
