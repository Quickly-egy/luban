# 📦 API تحديث بيانات الشحن - Update Shipping API

## 📋 نظرة عامة

هذا الـ API يتيح تحديث بيانات الشحن لطلب موجود في النظام عن طريق البحث باستخدام `order_number` وتحديث الحقول المطلوبة.

## 🌐 Base URL
```
http://your-domain.com/api
```

## 🔗 Endpoints

### PUT /external-order/update-shipping

**الوصف:** تحديث بيانات الشحن الخارجية لطلب موجود

**Method:** `PUT`
**Content-Type:** `application/json`
**Authentication:** غير مطلوب

---

## 📤 Request Headers
```http
Content-Type: application/json
```

## 📥 Request Body

### البنية الأساسية:
```json
{
  "order_number": "مطلوب - رقم الطلب للبحث",
  "client_order_ref": "اختياري - مرجع العميل",
  "order_awb_number": "اختياري - رقم الشحنة الأصلي",
  "external_order_ref": "اختياري - مرجع الطلب الخارجي",
  "external_awb_number": "اختياري - رقم الشحنة الخارجي",
  "external_item_awb_number": "اختياري - رقم عنصر الشحنة",
  "external_reference_id": "اختياري - معرف المرجع الخارجي",
  "consignment_number": "اختياري - رقم البوليصة",
  "external_shipping_details": "اختياري - تفاصيل الشحن (JSON Object)",
  "external_request_id": "اختياري - معرف الطلب الخارجي"
}
```

### مثال كامل:
```json
{
  "order_number": "ORD-2025-001",
  "client_order_ref": "CLI-REF-123",
  "order_awb_number": "LUBNGZ0000001",
  "external_order_ref": "EXT-REF-456",
  "external_awb_number": "LUBNGZ0000001",
  "external_item_awb_number": "[LUBNGZ0000001,]",
  "external_reference_id": "REF-789",
  "consignment_number": "P001234567",
  "external_shipping_details": {
    "type_of_order": "Forward",
    "order_number": "CLI-REF-123",
    "Total_Number_of_Packages_in_Shipment": "1",
    "consignment_number": "P001234567",
    "item_awb_number": "[LUBNGZ0000001,]",
    "order_awb_number": "LUBNGZ0000001",
    "reference_id": "REF-789",
    "status": "created",
    "tracking_url": "https://track.asyad.com/LUBNGZ0000001"
  },
  "external_request_id": "prod_mw_20250728_123456"
}
```

### مثال مبسط (تحديث AWB فقط):
```json
{
  "order_number": "ORD-2025-001",
  "external_awb_number": "LUBNGZ0000001"
}
```

---

## 📤 Response Format

### ✅ استجابة النجاح (200 OK)
```json
{
  "success": true,
  "message": "تم تحديث بيانات الشحن بنجاح",
  "data": {
    "order_id": 123,
    "order_number": "ORD-2025-001",
    "external_order_ref": "EXT-REF-456",
    "external_awb_number": "LUBNGZ0000001",
    "external_item_awb_number": "[LUBNGZ0000001,]",
    "external_reference_id": "REF-789",
    "consignment_number": "P001234567",
    "external_shipping_details": {
      "type_of_order": "Forward",
      "tracking_url": "https://track.asyad.com/LUBNGZ0000001"
    },
    "external_request_id": "prod_mw_20250728_123456",
    "shipped_at": "2025-07-28 21:05:27",
    "status": "pending",
    "updated_at": "2025-07-28T21:05:27.000000Z"
  },
  "updated_fields": [
    "external_order_ref",
    "external_awb_number",
    "shipped_at"
  ]
}
```

### ❌ طلب غير موجود (404 Not Found)
```json
{
  "success": false,
  "message": "لم يتم العثور على طلب بهذا الرقم",
  "error": "Order not found",
  "order_number": "INVALID_ORDER"
}
```

### ❌ رقم الطلب مفقود (400 Bad Request)
```json
{
  "success": false,
  "message": "order_number مطلوب",
  "error": "order_number is required"
}
```

### ❌ لا توجد بيانات للتحديث (400 Bad Request)
```json
{
  "success": false,
  "message": "لا توجد بيانات صالحة للتحديث",
  "error": "No valid data to update"
}
```

### ❌ خطأ في الخادم (500 Internal Server Error)
```json
{
  "success": false,
  "message": "حدث خطأ أثناء تحديث بيانات الشحن",
  "error": "Error details here"
}
```

---

## 📊 Response Fields Description

| الحقل | النوع | الوصف |
|-------|-------|--------|
| `success` | boolean | حالة نجاح/فشل العملية |
| `message` | string | رسالة توضيحية بالعربية |
| `data.order_id` | integer | معرف الطلب في قاعدة البيانات |
| `data.order_number` | string | رقم الطلب |
| `data.external_order_ref` | string | مرجع الطلب الخارجي |
| `data.external_awb_number` | string | رقم الشحنة الخارجي |
| `data.external_item_awb_number` | string | رقم عنصر الشحنة |
| `data.external_reference_id` | string | معرف المرجع الخارجي |
| `data.consignment_number` | string | رقم البوليصة |
| `data.external_shipping_details` | object | تفاصيل الشحن الخارجي (JSON) |
| `data.external_request_id` | string | معرف الطلب الخارجي |
| `data.shipped_at` | datetime | تاريخ الشحن |
| `data.status` | string | حالة الطلب |
| `data.updated_at` | datetime | تاريخ آخر تحديث |
| `updated_fields` | array | قائمة الحقول التي تم تحديثها |

---

## 🔧 أمثلة التطبيق

### JavaScript (Vanilla)
```javascript
async function updateShippingData(orderNumber, shippingData) {
    try {
        const response = await fetch('/api/external-order/update-shipping', {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                order_number: orderNumber,
                ...shippingData
            })
        });
        
        const result = await response.json();
        
        if (result.success) {
            console.log('تم تحديث بيانات الشحن بنجاح:', result.data);
            console.log('الحقول المحدثة:', result.updated_fields);
            return result.data;
        } else {
            console.error('خطأ في تحديث بيانات الشحن:', result.message);
            throw new Error(result.message);
        }
    } catch (error) {
        console.error('خطأ في الشبكة:', error);
        throw error;
    }
}

// مثال على الاستخدام
updateShippingData('ORD-2025-001', {
    external_awb_number: 'LUBNGZ0000001',
    consignment_number: 'P001234567'
});
```

### React Hook
```jsx
import { useState } from 'react';

function useShippingUpdate() {
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState(null);

    const updateShipping = async (orderNumber, shippingData) => {
        setLoading(true);
        setError(null);
        
        try {
            const response = await fetch('/api/external-order/update-shipping', {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    order_number: orderNumber,
                    ...shippingData
                })
            });
            
            const result = await response.json();
            
            if (!result.success) {
                throw new Error(result.message);
            }
            
            return result.data;
        } catch (err) {
            setError(err.message);
            throw err;
        } finally {
            setLoading(false);
        }
    };

    return { updateShipping, loading, error };
}

// مثال على الاستخدام في المكون
function ShippingUpdateComponent() {
    const { updateShipping, loading, error } = useShippingUpdate();

    const handleUpdate = async () => {
        try {
            const result = await updateShipping('ORD-2025-001', {
                external_awb_number: 'LUBNGZ0000001'
            });
            console.log('تم التحديث:', result);
        } catch (error) {
            console.error('خطأ:', error);
        }
    };

    return (
        <button onClick={handleUpdate} disabled={loading}>
            {loading ? 'جاري التحديث...' : 'تحديث بيانات الشحن'}
        </button>
    );
}
```

### Vue 3 (Composition API)
```vue
<template>
  <div>
    <button @click="updateShipping" :disabled="loading">
      {{ loading ? 'جاري التحديث...' : 'تحديث بيانات الشحن' }}
    </button>
    <div v-if="error" class="error">{{ error }}</div>
  </div>
</template>

<script setup>
import { ref } from 'vue';

const loading = ref(false);
const error = ref(null);

const updateShippingData = async (orderNumber, shippingData) => {
  loading.value = true;
  error.value = null;
  
  try {
    const response = await fetch('/api/external-order/update-shipping', {
      method: 'PUT',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify({
        order_number: orderNumber,
        ...shippingData
      })
    });
    
    const result = await response.json();
    
    if (!result.success) {
      throw new Error(result.message);
    }
    
    return result.data;
  } catch (err) {
    error.value = err.message;
    throw err;
  } finally {
    loading.value = false;
  }
};

const updateShipping = async () => {
  try {
    const result = await updateShippingData('ORD-2025-001', {
      external_awb_number: 'LUBNGZ0000001',
      consignment_number: 'P001234567'
    });
    console.log('تم التحديث:', result);
  } catch (error) {
    console.error('خطأ:', error);
  }
};
</script>
```

### jQuery
```javascript
function updateShippingData(orderNumber, shippingData) {
    return $.ajax({
        url: '/api/external-order/update-shipping',
        method: 'PUT',
        contentType: 'application/json',
        data: JSON.stringify({
            order_number: orderNumber,
            ...shippingData
        })
    }).done(function(result) {
        if (result.success) {
            console.log('تم تحديث بيانات الشحن بنجاح:', result.data);
            return result.data;
        } else {
            throw new Error(result.message);
        }
    }).fail(function(xhr) {
        const error = xhr.responseJSON || { message: 'خطأ في الشبكة' };
        console.error('خطأ في تحديث بيانات الشحن:', error.message);
        throw new Error(error.message);
    });
}

// مثال على الاستخدام
updateShippingData('ORD-2025-001', {
    external_awb_number: 'LUBNGZ0000001'
}).done(function(data) {
    alert('تم تحديث البيانات بنجاح!');
}).fail(function(error) {
    alert('حدث خطأ: ' + error.message);
});
```

### cURL Examples
```bash
# تحديث AWB فقط
curl -X PUT "http://your-domain.com/api/external-order/update-shipping" \
  -H "Content-Type: application/json" \
  -d '{
    "order_number": "ORD-2025-001",
    "external_awb_number": "LUBNGZ0000001"
  }'

# تحديث عدة حقول
curl -X PUT "http://your-domain.com/api/external-order/update-shipping" \
  -H "Content-Type: application/json" \
  -d '{
    "order_number": "ORD-2025-001",
    "external_awb_number": "LUBNGZ0000001",
    "consignment_number": "P001234567",
    "external_shipping_details": {
      "status": "shipped",
      "tracking_url": "https://track.asyad.com/LUBNGZ0000001"
    }
  }'
```

---

## ⚠️ ملاحظات مهمة

### 1. الحقول المطلوبة
- **`order_number`** هو الحقل الوحيد المطلوب
- جميع الحقول الأخرى اختيارية
- يجب إرسال حقل واحد على الأقل للتحديث (بالإضافة لـ order_number)

### 2. معالجة البيانات
- `external_shipping_details` يتم تحويله تلقائياً إلى JSON إذا تم إرساله كـ object
- `shipped_at` يتم إضافته تلقائياً إذا لم يكن موجوداً من قبل
- جميع الحقول المرسلة فقط يتم تحديثها

### 3. البحث عن الطلب
- البحث يتم باستخدام `order_number` بالضبط
- إذا لم يتم العثور على الطلب، سيتم إرجاع خطأ 404

### 4. الأمان
- لا يتطلب authentication حالياً
- يمكن إضافة middleware للأمان حسب الحاجة

### 5. Performance
- العملية سريعة لأنها تحدث الحقول المطلوبة فقط
- يتم استخدام index على order_number للبحث السريع

---

## 🔄 Workflow المقترح

```
1. الحصول على order_number من النظام
    ↓
2. جمع بيانات الشحن من API خارجي
    ↓
3. إرسال البيانات لـ update-shipping API
    ↓
4. التحقق من نجاح العملية
    ↓
5. عرض النتيجة للمستخدم
```

---

## 📞 الدعم والتواصل

في حالة وجود أي مشاكل أو أسئلة حول الـ API، يرجى التواصل مع فريق التطوير.

**تاريخ آخر تحديث:** يوليو 2025
**إصدار الـ API:** 1.0 