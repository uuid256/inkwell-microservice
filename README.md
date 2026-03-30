# inkwell

บริการ PHP ขนาดเบาสำหรับสร้างไฟล์ PDF จาก Twig template ผ่าน wkhtmltopdf

ส่ง POST request พร้อมข้อมูล → รับ URL ของไฟล์ PDF ที่ตั้งชื่อด้วย UUID

---

## เริ่มต้นใช้งาน

```bash
docker compose up --build
```

บริการจะพร้อมใช้งานที่ `http://localhost:8080`

> การ build ครั้งแรกใช้เวลาสักครู่ เนื่องจากต้องดาวน์โหลด wkhtmltopdf และฟอนต์ Sarabun

---

## API

### ตรวจสอบสถานะ

```bash
curl http://localhost:8080/health
```

```json
{ "status": "ok", "service": "inkwell" }
```

---

### สร้าง PDF

**`POST /generate`**

```bash
curl -X POST http://localhost:8080/generate \
  -H "Content-Type: application/json" \
  -d '{
    "template": "invoice",
    "data": {
      "invoice_no": "QT-2026-0001",
      "quote_date": "2026-03-30",
      "customer": {
        "name": "บริษัท ลูกค้า จำกัด"
      },
      "items": [
        { "description": "งานออกแบบเว็บไซต์", "qty": 1, "price": 25000 },
        { "description": "โดเมนและโฮสติ้ง 1 ปี",  "qty": 1, "price": 3500  }
      ],
      "total": 28500
    }
  }'
```

**Response (200 OK):**

```json
{
  "success": true,
  "uuid": "f47ac10b-58cc-4372-a567-0e02b2c3d479",
  "filename": "f47ac10b-58cc-4372-a567-0e02b2c3d479.pdf",
  "path": "/storage/f47ac10b-58cc-4372-a567-0e02b2c3d479.pdf",
  "url": "http://localhost:8080/files/f47ac10b-58cc-4372-a567-0e02b2c3d479.pdf",
  "generated_at": "2026-03-30T14:22:10+07:00"
}
```

**Error (422 — ข้อมูลไม่ถูกต้อง):**

```json
{
  "success": false,
  "error": "Validation failed",
  "messages": ["template 'xyz' not found. Available: invoice"]
}
```

**Error (500 — สร้าง PDF ไม่สำเร็จ):**

```json
{
  "success": false,
  "error": "PDF generation failed",
  "detail": "..."
}
```

---

### ดาวน์โหลด PDF

```bash
curl -O http://localhost:8080/files/f47ac10b-58cc-4372-a567-0e02b2c3d479.pdf
```

หรือเปิด `url` ที่ได้จาก response โดยตรงในเบราว์เซอร์

---

## ฟิลด์ที่รับใน Request

| ฟิลด์ | ประเภท | จำเป็น | คำอธิบาย |
|---|---|---|---|
| `template` | string | ใช่ | ชื่อ template (ไม่ต้องใส่ `.html.twig`) ต้องมีอยู่ใน `templates/` |
| `data` | object | ใช่ | ข้อมูลที่ส่งให้ template รูปแบบขึ้นอยู่กับแต่ละ template |

### ฟิลด์ของ template `invoice`

| ฟิลด์ | ประเภท | คำอธิบาย |
|---|---|---|
| `invoice_no` | string | เลขที่ใบเสนอราคา |
| `quote_date` | string | วันที่ในรูปแบบ `Y-m-d` เช่น `2026-03-30` |
| `customer.name` | string | ชื่อลูกค้า |
| `items` | array | รายการสินค้า/บริการ |
| `items[].description` | string | รายละเอียด |
| `items[].qty` | number | จำนวน |
| `items[].price` | number | ราคาต่อหน่วย |
| `total` | number | ยอดรวมสุทธิ |

---

## เพิ่ม Template ใหม่

1. สร้างไฟล์ `templates/{ชื่อ}.html.twig`
2. ใช้ `{{ data.your_field }}` เพื่อเข้าถึงข้อมูลจาก request
3. POST พร้อม `"template": "{ชื่อ}"` — ไม่ต้องแก้โค้ดหรือ restart

---

## การจัดเก็บไฟล์

PDF ที่สร้างแล้วจะถูกเก็บใน Docker volume (`pdf_storage`) และยังคงอยู่แม้ container จะ restart

สำหรับการพัฒนา หากต้องการเข้าถึงไฟล์จาก host ให้เปลี่ยน volume เป็น bind mount ใน `docker-compose.yml`:

```yaml
volumes:
  - ./storage:/app/storage
```

---

## หมายเหตุ

- PHP built-in server ทำงานแบบ single-threaded หากต้องการรองรับ request พร้อมกันหลายรายการ ให้เปลี่ยนเป็น php-fpm + nginx
- ไฟล์ PDF สะสมโดยไม่มีการลบอัตโนมัติ ควรวางแผนการจัดการพื้นที่สำหรับการใช้งานระยะยาว
- สามารถเปลี่ยน port `8080` ได้ใน `docker-compose.yml`
