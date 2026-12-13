# Workspace Rules for AI Agents

All guidelines defined in `agent.md` apply to this project.

## Pre-approved & Auto-Allowed Operations (อนุญาตให้ทำงานได้ทันทีโดยไม่ต้องขออนุญาต)

The AI agent is explicitly authorized to run the following diagnostic and status check operations without requesting user confirmation or approval:

1. **Check PHP version** (e.g., `php -v`, `docker compose exec app php -v`)
2. **Check Docker version** (e.g., `docker --version`, `docker compose version`)
3. **Check Git status** (e.g., `git status`)
4. **Check diff of docker-compose.yml** (e.g., `git diff docker-compose.yml`)

## Git Workflow Rules (ข้อกำหนดการทำงานกับ Git)
- **Automatic Commit on Push:** เมื่อผู้ใช้มีคำสั่ง `git push` ให้ดำเนินการทำ `git commit` ให้ด้วยเสมอ โดยต้องแยก commit ออกจากกันตาม function หรือ module อย่างชัดเจน ก่อนที่จะรันคำสั่ง `git push`
- **Automatic Push on Commit:** เมื่อผู้ใช้มีคำสั่ง `git commit` หลังจากที่ทำการ commit code เรียบร้อยแล้ว (โดยแยก commit ตาม function หรือ module อย่างชัดเจน) ให้สั่ง `git push` ไปยัง remote repository ต่อได้ทันที
- **Commit Separation:** ห้ามรวมการแก้ไขหลาย function/feature ที่ไม่เกี่ยวข้องกันไว้ใน commit เดียว ให้ทำการ `git add` และ `git commit` แยกทีละส่วนตามหน้าที่การทำงาน (function/module)
- **No Unsolicited Push:** ห้ามสั่ง `git push` หรือ `git commit` เองโดยพลการหากผู้ใช้ไม่ได้สั่งหรือร้องขอ

## General Development Rules
- **Language for Documentation:** Plans, walkthroughs, and explanations must be in Thai (ภาษาไทย).
- **Layout Reuse:** Use `layouts.app` and `layouts.topbar` for all blade views.
- **Global UI Notification & Confirmation Standard:** ห้ามใช้ Browser Native `alert()` และ `confirm()` ใน JavaScript หรือ Blade เด็ดขาด ให้ใช้ `window.showToast()`, `window.showConfirmModal()`, หรือ `window.showAlertModal()` ที่รวมไว้ใน `layouts.app` เสมอ และข้อความแจ้งเตือน CRUD (Create/Update/Delete/Copy/Validation/Warning) ทั้ง Backend และ Frontend ต้องใช้ **ภาษาไทยและรูปแบบเดียวกับหน้า Profile Template** เป็นมาตรฐานเดียวกันทั้งโปรเจค (Toast `success`/`primary`/`danger`, In-modal `#modalErrorAlert` สำหรับ Validation, `showConfirmModal` สำหรับยืนยัน, และ `showAlertModal` `type: 'warning'` สำหรับ `409`/`403`)
- **Master Data Caching Rule (Business Logic):** ข้อมูล Master หรือ Metadata ที่อ่านซ้ำบ่อยและไม่ค่อยเปลี่ยนแปลง (เช่น `sysfield_ex`) ต้องกำหนดระยะเวลา Cache 24 ชั่วโมง ผ่าน Eloquent Model Helper พร้อมกลไก Invalidate อัตโนมัติเมื่อมีการเปลี่ยนแปลง
- **Central Template Priority Rule (Business Logic):** หน้า Index ของเทมเพลตทุกประเภท (Header, Detail, Footer, Profile) ต้องจัดเรียงข้อมูลที่สร้างจากส่วนกลาง (`profile_id = 'ZZ00'`) แสดงเป็น Record แรกเสมอ พร้อม Badge "ส่วนกลาง" และตั้งค่า `order: []` ใน DataTable
- **Modular Blade Design:** หลีกเลี่ยง Monolithic Blade Files ขนาดใหญ่ในหน้าที่ซับซ้อน ให้แยก UI และ Logic ย่อยออกเป็น Blade Partials ในโฟลเดอร์ `partials/` เสมอ
- **General System CRUD UI Standard (User List Pattern):** เมนูที่เกี่ยวกับการจัดการข้อมูลทั่วไปของระบบ (ไม่เกี่ยวกับหน้าจัดการ Template ต่าง ๆ เช่น Users List, Application Partners หรือ Master Data ทั่วไป) ต้องใช้ Pattern เดียวกับหน้า **User List** เป็นมาตรฐานเดียวกันทั้งโปรเจค ได้แก่:
  - หน้า Index ใช้ Card (`card border-0 shadow-sm rounded-4`) พร้อม Header (Icon + Title + Subtitle และปุ่ม Create `btn-primary btn-sm rounded-pill`) และตาราง **Server-Side DataTables AJAX** (`pagingType: 'full_numbers'`, Localization ภาษาไทย, ปุ่ม Action แบบ `.btn-action`)
  - หน้า Create และ Edit แยกหน้าชัดเจน (`create.blade.php`, `edit.blade.php`) ใช้ Centered Card (`col-lg-9 col-xl-8`) พร้อมปุ่ม Back, Error Alert Box, และ Action Footer (`Cancel` + `Create`/`Save Changes`)
  - แสดงผล Flash Message ทั้งแบบ Bootstrap Alert และ `window.showToast()` และใช้ `window.showConfirmModal()` สำหรับการยืนยันทุกครั้ง
