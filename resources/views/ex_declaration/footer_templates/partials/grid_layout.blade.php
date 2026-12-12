<div class="designer-container">
    <div class="text-muted mb-3 text-center" style="font-size: 13px;">
        <i class="bi bi-info-circle me-1"></i> คลิกเลือกช่องบนแบบฟอร์มส่วนท้าย หรือลากฟิลด์จากแถบด้านขวามาวาง (Drag &amp; Drop) หรือกดปุ่ม <span class="badge bg-success rounded-circle" style="font-size: 10px;">+</span> เพื่อผูกข้อมูล
    </div>

    <div class="design-sheet-wrapper">
        <!-- Export Declaration Footer Layout (กศก. 101/1 - ตรงตามแบบฟอร์มตัวอย่าง) -->
        <div id="design-table-layout" class="{{ $isReadOnly ? 'readonly-mode' : '' }}">
            <!-- Rows 1-2, Col 1-2: พื้นที่ว่างด้านบนซ้าย (รองรับการวางฟิลด์เพิ่มเติม เช่น น้ำหนักรวม / Job No.) -->
            <div class="grid-cell" data-col="left" data-row="1" id="FL-1" style="grid-column: 1 / span 2; grid-row: 1 / span 2;">
                <span class="target-plus pos-top-left" id="tp-1-left-c1-top-left"></span>
                <span class="cell-content"></span>
            </div>

            <!-- Rows 1-2, Col 3: ป้าย "รวม / ยกไป" ชิดขวาหน้ากล่องยอดรวม -->
            <div class="grid-cell" data-col="left" data-row="1" id="FL-2" style="grid-column: 3; grid-row: 1 / span 2; justify-content: flex-end; padding-right: 10px;">
                <span class="target-plus pos-top-left" id="tp-1-left-c3-top-left"></span>
                <span class="cell-content me-2"></span>
                <span class="footer-total-label">รวม / ยกไป</span>
            </div>

            <!-- Row 1, Col 4: กล่องยอดรวมแถวบน (ช่องซ้าย) -->
            <div class="grid-cell footer-box-border" data-col="right" data-row="1" id="FR-1" style="grid-column: 4; grid-row: 1; border-top: none; border-right: none;">
                <span class="target-plus pos-bottom-left" id="tp-1-right-c4-bottom-left"></span>
                <span class="cell-content"></span>
            </div>

            <!-- Row 2, Col 4: กล่องยอดรวมแถวล่าง (ช่องซ้าย) -->
            <div class="grid-cell footer-box-border" data-col="right" data-row="2" id="FR-2" style="grid-column: 4; grid-row: 2; border-top: none; border-right: none;">
                <span class="target-plus pos-bottom-left" id="tp-2-right-c4-bottom-left"></span>
                <span class="cell-content"></span>
            </div>

            <!-- Rows 1-2, Col 5: กล่องยอดรวมขวา (ผสาน 2 แถว) -->
            <div class="grid-cell footer-box-border" data-col="right" data-row="1" id="FR-3" style="grid-column: 5; grid-row: 1 / span 2; border-top: none; border-right: none;">
                <span class="target-plus pos-bottom-left" id="tp-1-right-c5-bottom-left"></span>
                <span class="cell-content"></span>
            </div>

            <!-- Row 3, Col 1: พื้นที่ว่างเหนือกรอบประทับตราสมบูรณ์ -->
            <div class="grid-cell cell-static" data-col="left" data-row="3" id="FL-spacer-left" style="grid-column: 1; grid-row: 3;"></div>

            <!-- Row 3, Col 2-3: ข้อความคำรับรอง -->
            <div class="grid-cell cell-static" data-col="left" data-row="3" id="FL-cert-text" style="grid-column: 2 / span 2; grid-row: 3; align-items: flex-end; justify-content: flex-start; padding-left: 10%; padding-bottom: 4px;">
                <div class="footer-cert-text">
                    ข้าพเจ้าขอรับรองว่ารายการที่แสดงข้างต้นนี้เป็นความจริงทุกประการ<br>
                    หากไม่ถูกต้องครบถ้วนข้าพเจ้ายอมรับความผิดตามกฎหมาย
                </div>
            </div>

            <!-- Row 3, Col 4: ป้าย "รวมค่าภาษีอากรทั้งสิ้น" -->
            <div class="grid-cell cell-static" data-col="right" data-row="3" id="FR-tax-label" style="grid-column: 4; grid-row: 3; justify-content: flex-end; align-items: flex-end; padding-right: 10px; padding-bottom: 6px;">
                <span class="footer-total-label">รวมค่าภาษีอากรทั้งสิ้น</span>
            </div>

            <!-- Row 3, Col 5: กล่องรวมค่าภาษีอากรทั้งสิ้น (ขีดเส้นใต้คู่) -->
            <div class="grid-cell footer-total-double-line" data-col="right" data-row="3" id="FR-4" style="grid-column: 5; grid-row: 3; border-top: none;">
                <span class="target-plus pos-bottom-left" id="tp-3-right-c5-bottom-left"></span>
                <span class="cell-content"></span>
            </div>

            <!-- Rows 4-6, Col 1: กรอบประทับตราสมบูรณ์ / เจ้าหน้าที่ศุลกากร -->
            <div class="grid-cell footer-stamp-box" data-col="left" data-row="4" id="FL-3" style="grid-column: 1; grid-row: 4 / span 3;">
                <span class="footer-stamp-label">ประทับตราสมบูรณ์</span>
                <span class="target-plus pos-center" id="tp-4-left-c1-center"></span>
                <span class="cell-content"></span>
                <span class="footer-stamp-label">เจ้าหน้าที่ศุลกากร</span>
            </div>

            <!-- Row 4, Col 2-3: พื้นที่ว่างระหว่างคำรับรองกับลายมือชื่อ (รองรับการวางฟิลด์เสริม) -->
            <div class="grid-cell" data-col="left" data-row="4" id="FL-4" style="grid-column: 2 / span 2; grid-row: 4;">
                <span class="target-plus pos-bottom-left" id="tp-4-left-c2-bottom-left"></span>
                <span class="cell-content"></span>
            </div>

            <!-- Row 5, Col 2: ป้าย "(ลายมือชื่อผู้ส่งออก / ผู้รับมอบ)" -->
            <div class="grid-cell cell-static" data-col="left" data-row="5" id="FL-sign-label" style="grid-column: 2; grid-row: 5; justify-content: flex-end; align-items: flex-end;">
                <span class="footer-sign-label">(ลายมือชื่อผู้ส่งออก / ผู้รับมอบ)</span>
            </div>

            <!-- Row 5, Col 3: เส้นลายมือชื่อผู้ส่งออก / ผู้รับมอบ (รองรับการผูกฟิลด์ชื่อผู้จัดการ/ผู้รับมอบอำนาจ) -->
            <div class="grid-cell footer-sign-line-cell" data-col="left" data-row="5" id="FL-5" style="grid-column: 3; grid-row: 5;">
                <span class="footer-sign-line"></span>
                <span class="target-plus pos-bottom-left" id="tp-5-left-c3-bottom-left"></span>
                <span class="cell-content"></span>
            </div>

            <!-- Row 6, Col 2: ป้าย "วันที่ยื่น" -->
            <div class="grid-cell cell-static" data-col="left" data-row="6" id="FL-date-label" style="grid-column: 2; grid-row: 6; justify-content: flex-end; align-items: flex-end;">
                <span class="footer-sign-label">วันที่ยื่น</span>
            </div>

            <!-- Row 6, Col 3: เส้นวันที่ยื่น -->
            <div class="grid-cell footer-sign-line-cell" data-col="left" data-row="6" id="FL-6" style="grid-column: 3; grid-row: 6;">
                <span class="footer-sign-line"></span>
                <span class="target-plus pos-bottom-left" id="tp-6-left-c3-bottom-left"></span>
                <span class="cell-content"></span>
            </div>

            <!-- Rows 4-6, Col 4-5: พื้นที่ว่างด้านล่างขวา (รองรับการวางฟิลด์เพิ่มเติม เช่น เลขบัตร / Job No.) -->
            <div class="grid-cell" data-col="right" data-row="4" id="FR-5" style="grid-column: 4 / span 2; grid-row: 4 / span 3;">
                <span class="target-plus pos-bottom-right" id="tp-4-right-c4-bottom-right"></span>
                <span class="cell-content"></span>
            </div>
        </div>
    </div>
</div>
