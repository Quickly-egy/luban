# External Order API Documentation

## نظرة عامة

هذا الـ API يتيح لك إرسال طلبات الشحن إلى شركة ASYAD Express الخارجية من خلال خادم Laravel الخاص بنا. النظام يقوم بتسجيل الدخول تلقائياً ويحتفظ بالـ token في الذاكرة المؤقتة لتحسين الأداء.

**Base URL:**
```
https://app.quickly.codes/luban-elgazal/public/api
```

---

## الـ Endpoints المتاحة

### 1. إرسال طلب شحن
**POST /external-order**

إرسال طلب شحن جديد إلى شركة ASYAD Express.

#### Request Headers
```
Content-Type: application/json
```

#### Request Body
JSON object يحتوي على جميع بيانات الطلب كما هو مطلوب من ASYAD Express API:

```json
{
  "ClientOrderRef": "UNIQUE_ORDER_REF_123",
  "Description": "وصف الشحنة",
  "HandlingTypee": "Others",
  "ShippingCost": 0,
  "PaymentType": "PREPAID",
  "CODAmount": 0,
  "ShipmentProduct": "EXPRESS",
  "ShipmentService": "ALL_DAY",
  "OrderType": "DROPOFF",
  "PickupType": "Customer Pickup",
  "PickupDate": "2025-07-29",
  "TotalShipmentValue": 5,
  "JourneyOptions": {
    "AdditionalInfo": "",
    "NOReturn": false,
    "Extra": {}
  },
  "Consignee": {
    "Name": "اسم المستلم",
    "CompanyName": "اسم الشركة",
    "AddressLine1": "العنوان الأول",
    "AddressLine2": "العنوان الثاني",
    "Area": "المنطقة",
    "City": "المدينة",
    "Region": "المحافظة",
    "Country": "البلد",
    "ZipCode": "128",
    "MobileNo": "+962796246855",
    "PhoneNo": "",
    "Email": "receiver@email.com",
    "Latitude": "23.588797597",
    "Longitude": "58.284848184",
    "Instruction": "تعليمات التسليم",
    "What3Words": "",
    "NationalId": "",
    "ReferenceNo": "",
    "Vattaxcode": "",
    "Eorinumber": ""
  },
  "Shipper": {
    "ReturnAsSame": true,
    "ContactName": "اسم المرسل",
    "CompanyName": "اسم الشركة المرسلة",
    "AddressLine1": "عنوان المرسل الأول",
    "AddressLine2": "عنوان المرسل الثاني",
    "Area": "منطقة المرسل",
    "City": "مدينة المرسل",
    "Region": "محافظة المرسل",
    "Country": "بلد المرسل",
    "ZipCode": "121",
    "MobileNo": "962796246855",
    "TelephoneNo": "",
    "Email": "sender@email.com",
    "Latitude": "23.581069146",
    "Longitude": "58.257017583",
    "NationalId": "",
    "What3Words": "",
    "ReferenceOrderNo": "",
    "Vattaxcode": "",
    "Eorinumber": ""
  },
  "Return": {
    "ContactName": "",
    "CompanyName": "",
    "AddressLine1": "",
    "AddressLine2": "",
    "Area": "",
    "City": "",
    "Region": "",
    "Country": "",
    "ZipCode": "",
    "MobileNo": "",
    "TelephoneNo": "",
    "Email": "",
    "Latitude": "0.0",
    "Longitude": "0.0",
    "NationalId": "",
    "What3Words": "",
    "ReferenceOrderNo": "",
    "Vattaxcode": "",
    "Eorinumber": ""
  },
  "PackageDetails": [
    {
      "Package_AWB": "UNIQUE_PACKAGE_REF_123",
      "Weight": 0.1,
      "Width": 10,
      "Length": 15,
      "Height": 20
    }
  ]
}
```

#### Response - نجاح العملية

```json
{
  "success": true,
  "message": "تم إرسال الطلب بنجاح",
  "data": {
    "status": 200,
    "success": true,
    "data": {
      "ClientOrderRef": "UNIQUE_ORDER_REF_123",
      "order_awb_number": "LUBNGZ0000038",
      "pickup_date": "2025-07-29",
      "estimated_delivery": "2025-07-30"
    },
    "message": "Order created successfully",
    "request_id": "prod_mw_20250728..."
  },
  "external_api_status": 200
}
```

#### Response - فشل العملية

```json
{
  "success": false,
  "message": "فشل في إرسال الطلب إلى API الخارجي",
  "error": "Invalid input",
  "external_api_status": 400,
  "external_api_response": {
    "status": 400,
    "success": false,
    "data": {
      "errors": {
        "general": {
          "PaymentType": [
            "PaymentType Must be PREPAID"
          ]
        }
      }
    },
    "message": "Invalid input",
    "request_id": "prod_mw_20250728..."
  }
}
```

#### Response - الطلب موجود مسبقاً

```json
{
  "success": false,
  "message": "فشل في إرسال الطلب إلى API الخارجي",
  "error": "Order exists in system",
  "external_api_status": 302,
  "external_api_response": {
    "status": 302,
    "success": false,
    "data": {
      "ClientOrderRef": "UNIQUE_ORDER_REF_123",
      "order_awb_number": "LUBNGZ0000037"
    },
    "message": "Order exists in system",
    "request_id": "prod_mw_20250728..."
  }
}
```

---

### 2. اختبار الاتصال
**GET /external-order/test-connection**

يختبر الاتصال بـ API الخارجي ويتأكد من صحة تسجيل الدخول.

#### Response
```json
{
  "success": true,
  "message": "تم الاتصال بنجاح",
  "data": {
    "token_received": true,
    "token_length": 32,
    "api_base_url": "https://apix.asyadexpress.com",
    "username": "Luban_GH"
  }
}
```

---

### 3. حالة الـ Token
**GET /external-order/token-status**

يعرض حالة الـ token الحالي ومدة انتهاء صلاحيته.

#### Response
```json
{
  "success": true,
  "data": {
    "has_token": true,
    "token_length": 32,
    "expires_in_seconds": 3240,
    "expires_in_minutes": 54
  }
}
```

---

### 4. مسح الـ Token
**DELETE /external-order/clear-token**

يمسح الـ token من الذاكرة المؤقتة لإجبار النظام على تسجيل دخول جديد.

#### Response
```json
{
  "success": true,
  "message": "تم مسح token بنجاح"
}
```

---

## القيم المطلوبة والمسموحة

### PaymentType
- **PREPAID**: دفع مسبق (CODAmount يجب أن يكون 0)
- **COD**: الدفع عند الاستلام (CODAmount يجب أن يكون أكبر من 0)

### PickupType
- **SAMEDAY**: نفس اليوم
- **NEXTDAY**: اليوم التالي
- **Customer Pickup**: استلام العميل

### ShipmentProduct
- **EXPRESS**: شحن سريع
- **STANDARD**: شحن عادي

### ShipmentService
- **ALL_DAY**: طوال اليوم
- **MORNING**: صباحي
- **EVENING**: مسائي

### OrderType
- **DROPOFF**: تسليم
- **PICKUP**: استلام

---

## أمثلة JavaScript

### 1. إرسال طلب شحن - Vanilla JavaScript

```javascript
async function submitShippingOrder(orderData) {
    try {
        const response = await fetch('https://app.quickly.codes/luban-elgazal/public/api/external-order', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(orderData)
        });

        const result = await response.json();

        if (result.success) {
            console.log('تم إرسال الطلب بنجاح:', result.data);
            return {
                success: true,
                awbNumber: result.data.data.order_awb_number,
                orderRef: result.data.data.ClientOrderRef,
                pickupDate: result.data.data.pickup_date,
                estimatedDelivery: result.data.data.estimated_delivery
            };
        } else {
            console.error('فشل في إرسال الطلب:', result.error);
            return {
                success: false,
                error: result.error,
                details: result.external_api_response
            };
        }
    } catch (error) {
        console.error('خطأ في الشبكة:', error);
        return {
            success: false,
            error: 'Network error: ' + error.message
        };
    }
}

// مثال على الاستخدام
const orderData = {
    ClientOrderRef: "ORDER_" + Date.now(),
    Description: "شحنة تجريبية",
    HandlingTypee: "Others",
    ShippingCost: 0,
    PaymentType: "PREPAID",
    CODAmount: 0,
    ShipmentProduct: "EXPRESS",
    ShipmentService: "ALL_DAY",
    OrderType: "DROPOFF",
    PickupType: "Customer Pickup",
    PickupDate: "2025-07-29",
    TotalShipmentValue: 100,
    // ... باقي البيانات
};

submitShippingOrder(orderData).then(result => {
    if (result.success) {
        alert('تم إنشاء الطلب برقم: ' + result.awbNumber);
    } else {
        alert('فشل في إنشاء الطلب: ' + result.error);
    }
});
```

### 2. React Hook Example

```javascript
import { useState } from 'react';

function useShippingOrder() {
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState(null);

    const submitOrder = async (orderData) => {
        setLoading(true);
        setError(null);

        try {
            const response = await fetch('https://app.quickly.codes/luban-elgazal/public/api/external-order', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(orderData)
            });

            const result = await response.json();

            if (result.success) {
                return {
                    success: true,
                    awbNumber: result.data.data.order_awb_number,
                    orderRef: result.data.data.ClientOrderRef
                };
            } else {
                setError(result.error);
                return { success: false, error: result.error };
            }
        } catch (err) {
            setError('خطأ في الشبكة');
            return { success: false, error: 'خطأ في الشبكة' };
        } finally {
            setLoading(false);
        }
    };

    return { submitOrder, loading, error };
}

// الاستخدام في Component
function ShippingForm() {
    const { submitOrder, loading, error } = useShippingOrder();

    const handleSubmit = async (formData) => {
        const result = await submitOrder(formData);
        if (result.success) {
            console.log('تم إنشاء الطلب:', result.awbNumber);
        }
    };

    return (
        <div>
            {loading && <p>جاري الإرسال...</p>}
            {error && <p style={{color: 'red'}}>خطأ: {error}</p>}
            {/* باقي النموذج */}
        </div>
    );
}
```

### 3. Vue.js Composition API Example

```javascript
import { ref } from 'vue';

export function useShippingOrder() {
    const loading = ref(false);
    const error = ref(null);

    const submitOrder = async (orderData) => {
        loading.value = true;
        error.value = null;

        try {
            const response = await fetch('https://app.quickly.codes/luban-elgazal/public/api/external-order', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(orderData)
            });

            const result = await response.json();

            if (result.success) {
                return {
                    success: true,
                    awbNumber: result.data.data.order_awb_number,
                    orderRef: result.data.data.ClientOrderRef
                };
            } else {
                error.value = result.error;
                return { success: false, error: result.error };
            }
        } catch (err) {
            error.value = 'خطأ في الشبكة';
            return { success: false, error: 'خطأ في الشبكة' };
        } finally {
            loading.value = false;
        }
    };

    return { submitOrder, loading, error };
}
```

### 4. jQuery Example

```javascript
function submitShippingOrderJQuery(orderData) {
    return $.ajax({
        url: 'https://app.quickly.codes/luban-elgazal/public/api/external-order',
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify(orderData),
        success: function(result) {
            if (result.success) {
                console.log('تم إنشاء الطلب:', result.data.data.order_awb_number);
                return result;
            } else {
                console.error('فشل:', result.error);
                return result;
            }
        },
        error: function(xhr, status, error) {
            console.error('خطأ في الشبكة:', error);
            return { success: false, error: error };
        }
    });
}

// الاستخدام
submitShippingOrderJQuery(orderData).done(function(result) {
    if (result.success) {
        alert('تم إنشاء الطلب بنجاح');
    } else {
        alert('فشل في إنشاء الطلب');
    }
});
```

---

## معالجة الأخطاء

### أنواع الأخطاء المتوقعة

1. **خطأ في البيانات (400)**
   - بيانات مفقودة أو غير صحيحة
   - قيم غير مسموحة في الحقول المطلوبة

2. **طلب موجود مسبقاً (302)**
   - `ClientOrderRef` مستخدم من قبل
   - يحتوي على رقم الـ AWB الخاص بالطلب الموجود

3. **خطأ في الخادم (500)**
   - مشكلة في الاتصال بالـ API الخارجي
   - خطأ في الخادم الداخلي

4. **خطأ في المصادقة (401)**
   - فشل في تسجيل الدخول للـ API الخارجي
   - انتهاء صلاحية الـ token

### نصائح لمعالجة الأخطاء

```javascript
function handleOrderResponse(result) {
    if (result.success) {
        // نجح الطلب
        return {
            status: 'success',
            message: 'تم إنشاء الطلب بنجاح',
            awbNumber: result.data.data.order_awb_number
        };
    }

    // فشل الطلب
    const status = result.external_api_status;
    
    switch (status) {
        case 302:
            return {
                status: 'duplicate',
                message: 'هذا الطلب موجود مسبقاً',
                existingAWB: result.external_api_response.data.order_awb_number
            };
        
        case 400:
            const errors = result.external_api_response.data.errors;
            return {
                status: 'validation_error',
                message: 'يرجى مراجعة البيانات المدخلة',
                details: errors
            };
        
        case 401:
            return {
                status: 'auth_error',
                message: 'خطأ في المصادقة، يرجى المحاولة مرة أخرى'
            };
        
        default:
            return {
                status: 'error',
                message: 'حدث خطأ غير متوقع'
            };
    }
}
```

---

## اختبار الـ API

### اختبار الاتصال

```javascript
// اختبار الاتصال بالـ API
fetch('https://app.quickly.codes/luban-elgazal/public/api/external-order/test-connection')
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            console.log('✅ الاتصال يعمل بشكل طبيعي');
        } else {
            console.log('❌ مشكلة في الاتصال');
        }
    });
```

### اختبار حالة الـ Token

```javascript
// التحقق من حالة الـ token
fetch('https://app.quickly.codes/luban-elgazal/public/api/external-order/token-status')
    .then(response => response.json())
    .then(result => {
        if (result.data.has_token) {
            console.log(`Token صالح لـ ${result.data.expires_in_minutes} دقيقة`);
        } else {
            console.log('لا يوجد token صالح');
        }
    });
```

---

## نصائح مهمة

1. **ClientOrderRef يجب أن يكون فريد**
   - استخدم timestamp أو UUID لضمان عدم التكرار

2. **PaymentType و CODAmount مترابطان**
   - PREPAID → CODAmount = 0
   - COD → CODAmount > 0

3. **PickupDate يجب أن يكون في المستقبل**
   - تاريخ اليوم أو أي تاريخ مستقبلي

4. **معلومات الاتصال مطلوبة**
   - رقم الهاتف والإيميل ضروريان للمرسل والمستلم

5. **معالجة الأخطاء**
   - تحقق دائماً من `success` في الاستجابة
   - استخدم `external_api_response` للحصول على تفاصيل الخطأ

6. **Performance**
   - النظام يحتفظ بالـ token لمدة 55 دقيقة
   - لا حاجة لإدارة المصادقة يدوياً 