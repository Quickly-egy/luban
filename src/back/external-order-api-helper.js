/**
 * External Order API Helper Functions
 * 
 * هذا الملف يحتوي على functions جاهزة للاستخدام مع External Order API
 * 
 * Base URL: https://app.quickly.codes/luban-elgazal/public/api
 */

const EXTERNAL_ORDER_API_BASE = 'https://app.quickly.codes/luban-elgazal/public/api';

/**
 * إرسال طلب شحن إلى API الخارجي
 * @param {Object} orderData - بيانات الطلب
 * @returns {Promise<Object>} نتيجة العملية
 */
async function submitExternalOrder(orderData) {
    try {
        // التأكد من وجود ClientOrderRef فريد
        if (!orderData.ClientOrderRef) {
            orderData.ClientOrderRef = 'ORDER_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
        }

        const response = await fetch(`${EXTERNAL_ORDER_API_BASE}/external-order`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(orderData)
        });

        const result = await response.json();

        // معالجة النتيجة
        if (result.success) {
            return {
                success: true,
                message: 'تم إنشاء الطلب بنجاح',
                data: {
                    awbNumber: result.data.data.order_awb_number,
                    orderRef: result.data.data.ClientOrderRef,
                    pickupDate: result.data.data.pickup_date,
                    estimatedDelivery: result.data.data.estimated_delivery,
                    externalRequestId: result.data.request_id
                }
            };
        } else {
            // تحليل نوع الخطأ
            return handleOrderError(result);
        }
    } catch (error) {
        console.error('خطأ في الشبكة:', error);
        return {
            success: false,
            message: 'خطأ في الاتصال بالخادم',
            error: 'Network error: ' + error.message,
            type: 'network_error'
        };
    }
}

/**
 * معالجة أخطاء الطلبات
 * @param {Object} result - نتيجة الـ API
 * @returns {Object} معلومات الخطأ المعالجة
 */
function handleOrderError(result) {
    const status = result.external_api_status;
    
    switch (status) {
        case 302:
            return {
                success: false,
                message: 'هذا الطلب موجود مسبقاً في النظام',
                error: result.error,
                type: 'duplicate_order',
                data: {
                    existingAWB: result.external_api_response?.data?.order_awb_number,
                    orderRef: result.external_api_response?.data?.ClientOrderRef
                }
            };
        
        case 400:
            const errors = result.external_api_response?.data?.errors || {};
            return {
                success: false,
                message: 'يرجى مراجعة البيانات المدخلة',
                error: result.error,
                type: 'validation_error',
                validationErrors: errors
            };
        
        case 401:
            return {
                success: false,
                message: 'خطأ في المصادقة، يرجى المحاولة مرة أخرى',
                error: result.error,
                type: 'auth_error'
            };
        
        default:
            return {
                success: false,
                message: 'حدث خطأ غير متوقع',
                error: result.error,
                type: 'unknown_error',
                details: result.external_api_response
            };
    }
}

/**
 * إنشاء order data من النموذج
 * @param {Object} formData - بيانات النموذج
 * @returns {Object} بيانات مُنسقة للـ API
 */
function createOrderData(formData) {
    return {
        ClientOrderRef: formData.orderRef || 'ORDER_' + Date.now(),
        Description: formData.description || 'شحنة من المتجر الإلكتروني',
        HandlingTypee: formData.handlingType || 'Others',
        ShippingCost: parseFloat(formData.shippingCost) || 0,
        PaymentType: formData.paymentType || 'PREPAID',
        CODAmount: formData.paymentType === 'COD' ? parseFloat(formData.codAmount) || 0 : 0,
        ShipmentProduct: formData.shipmentProduct || 'EXPRESS',
        ShipmentService: formData.shipmentService || 'ALL_DAY',
        OrderType: formData.orderType || 'DROPOFF',
        PickupType: formData.pickupType || 'Customer Pickup',
        PickupDate: formData.pickupDate || getTomorrowDate(),
        TotalShipmentValue: parseFloat(formData.totalValue) || 0,
        JourneyOptions: {
            AdditionalInfo: formData.additionalInfo || '',
            NOReturn: formData.noReturn || false,
            Extra: formData.extraOptions || {}
        },
        Consignee: {
            Name: formData.consignee.name,
            CompanyName: formData.consignee.companyName || '',
            AddressLine1: formData.consignee.addressLine1,
            AddressLine2: formData.consignee.addressLine2 || '',
            Area: formData.consignee.area,
            City: formData.consignee.city,
            Region: formData.consignee.region,
            Country: formData.consignee.country,
            ZipCode: formData.consignee.zipCode || '',
            MobileNo: formData.consignee.mobileNo,
            PhoneNo: formData.consignee.phoneNo || '',
            Email: formData.consignee.email,
            Latitude: formData.consignee.latitude || '0.0',
            Longitude: formData.consignee.longitude || '0.0',
            Instruction: formData.consignee.instruction || '',
            What3Words: formData.consignee.what3Words || '',
            NationalId: formData.consignee.nationalId || '',
            ReferenceNo: formData.consignee.referenceNo || '',
            Vattaxcode: formData.consignee.vatTaxCode || '',
            Eorinumber: formData.consignee.eoriNumber || ''
        },
        Shipper: {
            ReturnAsSame: formData.shipper.returnAsSame || true,
            ContactName: formData.shipper.contactName,
            CompanyName: formData.shipper.companyName || '',
            AddressLine1: formData.shipper.addressLine1,
            AddressLine2: formData.shipper.addressLine2 || '',
            Area: formData.shipper.area,
            City: formData.shipper.city,
            Region: formData.shipper.region,
            Country: formData.shipper.country,
            ZipCode: formData.shipper.zipCode || '',
            MobileNo: formData.shipper.mobileNo,
            TelephoneNo: formData.shipper.telephoneNo || '',
            Email: formData.shipper.email,
            Latitude: formData.shipper.latitude || '0.0',
            Longitude: formData.shipper.longitude || '0.0',
            NationalId: formData.shipper.nationalId || '',
            What3Words: formData.shipper.what3Words || '',
            ReferenceOrderNo: formData.shipper.referenceOrderNo || '',
            Vattaxcode: formData.shipper.vatTaxCode || '',
            Eorinumber: formData.shipper.eoriNumber || ''
        },
        Return: {
            ContactName: formData.return?.contactName || '',
            CompanyName: formData.return?.companyName || '',
            AddressLine1: formData.return?.addressLine1 || '',
            AddressLine2: formData.return?.addressLine2 || '',
            Area: formData.return?.area || '',
            City: formData.return?.city || '',
            Region: formData.return?.region || '',
            Country: formData.return?.country || '',
            ZipCode: formData.return?.zipCode || '',
            MobileNo: formData.return?.mobileNo || '',
            TelephoneNo: formData.return?.telephoneNo || '',
            Email: formData.return?.email || '',
            Latitude: formData.return?.latitude || '0.0',
            Longitude: formData.return?.longitude || '0.0',
            NationalId: formData.return?.nationalId || '',
            What3Words: formData.return?.what3Words || '',
            ReferenceOrderNo: formData.return?.referenceOrderNo || '',
            Vattaxcode: formData.return?.vatTaxCode || '',
            Eorinumber: formData.return?.eoriNumber || ''
        },
        PackageDetails: formData.packages || [{
            Package_AWB: 'PKG_' + Date.now(),
            Weight: parseFloat(formData.package?.weight) || 0.1,
            Width: parseFloat(formData.package?.width) || 10,
            Length: parseFloat(formData.package?.length) || 15,
            Height: parseFloat(formData.package?.height) || 20
        }]
    };
}

/**
 * اختبار الاتصال بالـ API
 * @returns {Promise<Object>} نتيجة اختبار الاتصال
 */
async function testExternalAPIConnection() {
    try {
        const response = await fetch(`${EXTERNAL_ORDER_API_BASE}/external-order/test-connection`);
        const result = await response.json();

        return {
            success: result.success,
            message: result.message,
            connected: result.success,
            details: result.data
        };
    } catch (error) {
        return {
            success: false,
            message: 'خطأ في الاتصال',
            connected: false,
            error: error.message
        };
    }
}

/**
 * التحقق من حالة الـ token
 * @returns {Promise<Object>} معلومات الـ token
 */
async function getExternalAPITokenStatus() {
    try {
        const response = await fetch(`${EXTERNAL_ORDER_API_BASE}/external-order/token-status`);
        const result = await response.json();

        return {
            success: result.success,
            hasToken: result.data.has_token,
            expiresInMinutes: result.data.expires_in_minutes,
            expiresInSeconds: result.data.expires_in_seconds,
            tokenLength: result.data.token_length
        };
    } catch (error) {
        return {
            success: false,
            error: error.message
        };
    }
}

/**
 * مسح الـ token (لإجبار تسجيل دخول جديد)
 * @returns {Promise<Object>} نتيجة العملية
 */
async function clearExternalAPIToken() {
    try {
        const response = await fetch(`${EXTERNAL_ORDER_API_BASE}/external-order/clear-token`, {
            method: 'DELETE'
        });
        const result = await response.json();

        return {
            success: result.success,
            message: result.message
        };
    } catch (error) {
        return {
            success: false,
            error: error.message
        };
    }
}

/**
 * التحقق من صحة بيانات الطلب
 * @param {Object} orderData - بيانات الطلب
 * @returns {Object} نتيجة التحقق
 */
function validateOrderData(orderData) {
    const errors = [];

    // التحقق من البيانات الأساسية
    if (!orderData.ClientOrderRef) {
        errors.push('ClientOrderRef مطلوب');
    }

    if (!orderData.Description) {
        errors.push('Description مطلوب');
    }

    // التحقق من PaymentType و CODAmount
    if (orderData.PaymentType === 'COD' && (!orderData.CODAmount || orderData.CODAmount <= 0)) {
        errors.push('CODAmount يجب أن يكون أكبر من 0 عند استخدام COD');
    }

    if (orderData.PaymentType === 'PREPAID' && orderData.CODAmount > 0) {
        errors.push('CODAmount يجب أن يكون 0 عند استخدام PREPAID');
    }

    // التحقق من معلومات المستلم
    if (!orderData.Consignee) {
        errors.push('معلومات المستلم مطلوبة');
    } else {
        if (!orderData.Consignee.Name) errors.push('اسم المستلم مطلوب');
        if (!orderData.Consignee.MobileNo) errors.push('رقم هاتف المستلم مطلوب');
        if (!orderData.Consignee.Email) errors.push('إيميل المستلم مطلوب');
        if (!orderData.Consignee.AddressLine1) errors.push('عنوان المستلم مطلوب');
        if (!orderData.Consignee.City) errors.push('مدينة المستلم مطلوبة');
        if (!orderData.Consignee.Country) errors.push('بلد المستلم مطلوب');
    }

    // التحقق من معلومات المرسل
    if (!orderData.Shipper) {
        errors.push('معلومات المرسل مطلوبة');
    } else {
        if (!orderData.Shipper.ContactName) errors.push('اسم المرسل مطلوب');
        if (!orderData.Shipper.MobileNo) errors.push('رقم هاتف المرسل مطلوب');
        if (!orderData.Shipper.Email) errors.push('إيميل المرسل مطلوب');
        if (!orderData.Shipper.AddressLine1) errors.push('عنوان المرسل مطلوب');
        if (!orderData.Shipper.City) errors.push('مدينة المرسل مطلوبة');
        if (!orderData.Shipper.Country) errors.push('بلد المرسل مطلوب');
    }

    // التحقق من تفاصيل الطرد
    if (!orderData.PackageDetails || orderData.PackageDetails.length === 0) {
        errors.push('تفاصيل الطرد مطلوبة');
    } else {
        orderData.PackageDetails.forEach((pkg, index) => {
            if (!pkg.Weight || pkg.Weight <= 0) errors.push(`وزن الطرد ${index + 1} يجب أن يكون أكبر من 0`);
            if (!pkg.Width || pkg.Width <= 0) errors.push(`عرض الطرد ${index + 1} يجب أن يكون أكبر من 0`);
            if (!pkg.Length || pkg.Length <= 0) errors.push(`طول الطرد ${index + 1} يجب أن يكون أكبر من 0`);
            if (!pkg.Height || pkg.Height <= 0) errors.push(`ارتفاع الطرد ${index + 1} يجب أن يكون أكبر من 0`);
        });
    }

    return {
        isValid: errors.length === 0,
        errors: errors
    };
}

/**
 * الحصول على تاريخ الغد بصيغة YYYY-MM-DD
 * @returns {string} تاريخ الغد
 */
function getTomorrowDate() {
    const tomorrow = new Date();
    tomorrow.setDate(tomorrow.getDate() + 1);
    return tomorrow.toISOString().split('T')[0];
}

/**
 * تنسيق رقم الـ AWB للعرض
 * @param {string} awbNumber - رقم الـ AWB
 * @returns {string} رقم منسق
 */
function formatAWBNumber(awbNumber) {
    if (!awbNumber) return '';
    return awbNumber.replace(/(.{6})(.{7})/, '$1-$2');
}

/**
 * إنشاء مرجع طلب فريد
 * @param {string} prefix - البادئة (اختياري)
 * @returns {string} مرجع فريد
 */
function generateUniqueOrderRef(prefix = 'ORDER') {
    const timestamp = Date.now();
    const random = Math.random().toString(36).substr(2, 5).toUpperCase();
    return `${prefix}_${timestamp}_${random}`;
}

// تصدير الـ functions للاستخدام في التطبيق
if (typeof module !== 'undefined' && module.exports) {
    // Node.js environment
    module.exports = {
        submitExternalOrder,
        handleOrderError,
        createOrderData,
        testExternalAPIConnection,
        getExternalAPITokenStatus,
        clearExternalAPIToken,
        validateOrderData,
        getTomorrowDate,
        formatAWBNumber,
        generateUniqueOrderRef,
        EXTERNAL_ORDER_API_BASE
    };
} else {
    // Browser environment
    window.ExternalOrderAPI = {
        submitExternalOrder,
        handleOrderError,
        createOrderData,
        testExternalAPIConnection,
        getExternalAPITokenStatus,
        clearExternalAPIToken,
        validateOrderData,
        getTomorrowDate,
        formatAWBNumber,
        generateUniqueOrderRef,
        EXTERNAL_ORDER_API_BASE
    };
}

/**
 * مثال على الاستخدام:
 * 
 * // 1. اختبار الاتصال
 * const connectionTest = await testExternalAPIConnection();
 * console.log('API Connection:', connectionTest.connected);
 * 
 * // 2. إنشاء طلب
 * const formData = {
 *     description: 'شحنة تجريبية',
 *     paymentType: 'PREPAID',
 *     consignee: {
 *         name: 'أحمد محمد',
 *         mobileNo: '+962791234567',
 *         email: 'ahmed@example.com',
 *         addressLine1: 'شارع الملك عبدالله',
 *         city: 'عمان',
 *         region: 'العاصمة',
 *         country: 'Jordan'
 *     },
 *     shipper: {
 *         contactName: 'متجري الإلكتروني',
 *         mobileNo: '+962791234568',
 *         email: 'store@example.com',
 *         addressLine1: 'المدينة الصناعية',
 *         city: 'عمان',
 *         region: 'العاصمة',
 *         country: 'Jordan'
 *     }
 * };
 * 
 * const orderData = createOrderData(formData);
 * const validation = validateOrderData(orderData);
 * 
 * if (validation.isValid) {
 *     const result = await submitExternalOrder(orderData);
 *     if (result.success) {
 *         console.log('تم إنشاء الطلب:', result.data.awbNumber);
 *     } else {
 *         console.error('فشل:', result.message);
 *     }
 * } else {
 *     console.error('أخطاء في البيانات:', validation.errors);
 * }
 */ 