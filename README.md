# เซียนล่าหม่าล่า – Employee System (PHP + MySQL)

Starter kit สำหรับระบบจัดการพนักงาน เชื่อม LINE LIFF, เช็คอินแบบ Geofence, ระบบลา และหลังบ้าน Admin
- Front: PHP + HTML/CSS/JS ธรรมดา (ไม่ใช้ framework)
- API: PHP (PDO + REST-ish)
- DB: MySQL 8+

## โครงสร้าง
- /public: หน้า UI สำหรับพนักงาน (LIFF)
- /api: REST endpoints
- /admin: หลังบ้าน Admin (ตัวอย่างหน้าพื้นฐาน)
- /uploads: เก็บไฟล์แนบใบลา
- /schema.sql: สคริปต์สร้างฐานข้อมูล
- /config.php + .env.example: การตั้งค่า

## วิธีติดตั้งเร็วๆ
1) สร้าง DB (รัน `schema.sql`)
2) คัดลอกไฟล์ทั้งหมดขึ้นโฮสติ้ง (โฟลเดอร์ public เป็น DocumentRoot ได้ หรือ map URL ตามต้องการ)
3) คัดลอก `.env.example` เป็น `.env` แล้วกรอกค่า
4) ให้สิทธิ์เขียนโฟลเดอร์ `/uploads`
5) ตั้งค่า LIFF + LINE OA แล้วทดสอบ /public/index.php

> **สำคัญ**: อย่า commit `.env` จริง และอย่าเผยแพร่ token/secret สู่สาธารณะ
