/**
 * 📦 Update Shipping API Helper Functions
 * ملف مساعد لـ API تحديث بيانات الشحن
 * 
 * يحتوي على دوال جاهزة للاستخدام مع API تحديث بيانات الشحن
 */

// =============================================================================
// الدوال الأساسية - Core Functions
// =============================================================================

/**
 * تحديث بيانات الشحن لطلب موجود
 * @param {string} orderNumber - رقم الطلب (مطلوب)
 * @param {Object} shippingData - بيانات الشحن للتحديث
 * @param {Object} options - خيارات إضافية
 * @returns {Promise<Object>} - بيانات الطلب المحدثة
 */
async function updateShippingData(orderNumber, shippingData = {}, options = {}) {
    const {
        baseUrl = '/api',
        timeout = 10000,
        retries = 3
    } = options;

    // التحقق من صحة البيانات المدخلة
    if (!orderNumber || typeof orderNumber !== 'string') {
        throw new Error('رقم الطلب مطلوب ويجب أن يكون نص');
    }

    if (typeof shippingData !== 'object' || shippingData === null) {
        throw new Error('بيانات الشحن يجب أن تكون object');
    }

    // إعداد البيانات للإرسال
    const requestData = {
        order_number: orderNumber.trim(),
        ...shippingData
    };

    // التحقق من وجود بيانات للتحديث
    if (Object.keys(requestData).length === 1) {
        throw new Error('يجب إرسال حقل واحد على الأقل للتحديث بالإضافة لرقم الطلب');
    }

    let lastError;
    
    for (let attempt = 1; attempt <= retries; attempt++) {
        try {
            console.log(`🔄 محاولة تحديث البيانات ${attempt}/${retries} لطلب:`, orderNumber);

            // إنشاء controller للتحكم في timeout
            const controller = new AbortController();
            const timeoutId = setTimeout(() => controller.abort(), timeout);

            const response = await fetch(`${baseUrl}/external-order/update-shipping`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(requestData),
                signal: controller.signal
            });

            clearTimeout(timeoutId);

            const result = await response.json();

            if (result.success) {
                console.log('✅ تم تحديث بيانات الشحن بنجاح:', {
                    order_id: result.data.order_id,
                    order_number: result.data.order_number,
                    updated_fields: result.updated_fields
                });
                
                return result.data;
            } else {
                throw new Error(result.message || 'فشل في تحديث بيانات الشحن');
            }

        } catch (error) {
            lastError = error;
            
            if (error.name === 'AbortError') {
                console.warn(`⏰ انتهت مهلة الانتظار للمحاولة ${attempt}`);
            } else if (attempt < retries && shouldRetry(error)) {
                console.warn(`⚠️ فشل المحاولة ${attempt}، سيتم إعادة المحاولة...`, error.message);
                await sleep(1000 * attempt); // تأخير متزايد
                continue;
            }
            
            console.error(`❌ خطأ في تحديث بيانات الشحن (محاولة ${attempt}):`, error);
            
            if (attempt === retries) {
                break;
            }
        }
    }

    throw lastError;
}

/**
 * تحديث AWB فقط (دالة مبسطة)
 * @param {string} orderNumber - رقم الطلب
 * @param {string} awbNumber - رقم الشحنة
 * @returns {Promise<Object>}
 */
async function updateAWBNumber(orderNumber, awbNumber) {
    return await updateShippingData(orderNumber, {
        external_awb_number: awbNumber
    });
}

/**
 * تحديث رقم البوليصة
 * @param {string} orderNumber - رقم الطلب
 * @param {string} consignmentNumber - رقم البوليصة
 * @returns {Promise<Object>}
 */
async function updateConsignmentNumber(orderNumber, consignmentNumber) {
    return await updateShippingData(orderNumber, {
        consignment_number: consignmentNumber
    });
}

/**
 * تحديث تفاصيل الشحن الكاملة
 * @param {string} orderNumber - رقم الطلب
 * @param {Object} shippingDetails - تفاصيل الشحن
 * @returns {Promise<Object>}
 */
async function updateFullShippingDetails(orderNumber, shippingDetails) {
    return await updateShippingData(orderNumber, {
        external_shipping_details: shippingDetails
    });
}

// =============================================================================
// دوال معالجة الأخطاء - Error Handling Functions
// =============================================================================

/**
 * معالج الأخطاء الموحد
 * @param {Error} error - الخطأ
 * @returns {Object} - تفاصيل الخطأ منسقة
 */
function handleShippingUpdateError(error) {
    const errorInfo = {
        type: 'unknown',
        message: error.message || 'خطأ غير معروف',
        code: null,
        retryable: false
    };

    if (error.name === 'AbortError') {
        errorInfo.type = 'timeout';
        errorInfo.message = 'انتهت مهلة الانتظار';
        errorInfo.retryable = true;
    } else if (error.message.includes('order_number مطلوب')) {
        errorInfo.type = 'validation';
        errorInfo.code = 'MISSING_ORDER_NUMBER';
    } else if (error.message.includes('لم يتم العثور على طلب')) {
        errorInfo.type = 'not_found';
        errorInfo.code = 'ORDER_NOT_FOUND';
    } else if (error.message.includes('لا توجد بيانات صالحة')) {
        errorInfo.type = 'validation';
        errorInfo.code = 'NO_VALID_DATA';
    } else if (error.message.includes('Failed to fetch') || error.message.includes('Network')) {
        errorInfo.type = 'network';
        errorInfo.retryable = true;
    }

    return errorInfo;
}

/**
 * التحقق من إمكانية إعادة المحاولة
 * @param {Error} error - الخطأ
 * @returns {boolean}
 */
function shouldRetry(error) {
    const errorInfo = handleShippingUpdateError(error);
    return errorInfo.retryable;
}

// =============================================================================
// دوال التحقق والتنسيق - Validation & Formatting Functions
// =============================================================================

/**
 * التحقق من صحة بيانات الشحن
 * @param {Object} shippingData - بيانات الشحن
 * @returns {Object} - نتيجة التحقق
 */
function validateShippingData(shippingData) {
    const errors = [];
    const warnings = [];

    if (!shippingData || typeof shippingData !== 'object') {
        errors.push('بيانات الشحن يجب أن تكون object');
        return { valid: false, errors, warnings };
    }

    // التحقق من الحقول الاختيارية
    const allowedFields = [
        'client_order_ref',
        'order_awb_number', 
        'external_order_ref',
        'external_awb_number',
        'external_item_awb_number',
        'external_reference_id',
        'consignment_number',
        'external_shipping_details',
        'external_request_id'
    ];

    const providedFields = Object.keys(shippingData);
    const invalidFields = providedFields.filter(field => !allowedFields.includes(field));

    if (invalidFields.length > 0) {
        warnings.push(`حقول غير معروفة سيتم تجاهلها: ${invalidFields.join(', ')}`);
    }

    // التحقق من أنواع البيانات
    if (shippingData.external_shipping_details && 
        typeof shippingData.external_shipping_details !== 'object') {
        errors.push('external_shipping_details يجب أن يكون object');
    }

    return {
        valid: errors.length === 0,
        errors,
        warnings
    };
}

/**
 * تنسيق بيانات الشحن للإرسال
 * @param {Object} rawData - البيانات الخام
 * @returns {Object} - البيانات المنسقة
 */
function formatShippingData(rawData) {
    const formatted = {};

    // قائمة الحقول المسموحة وتنسيقها
    const fieldMappings = {
        clientOrderRef: 'client_order_ref',
        orderAwbNumber: 'order_awb_number',
        externalOrderRef: 'external_order_ref',
        externalAwbNumber: 'external_awb_number',
        externalItemAwbNumber: 'external_item_awb_number',
        externalReferenceId: 'external_reference_id',
        consignmentNumber: 'consignment_number',
        externalShippingDetails: 'external_shipping_details',
        externalRequestId: 'external_request_id'
    };

    // تنسيق الحقول
    Object.entries(rawData).forEach(([key, value]) => {
        const normalizedKey = fieldMappings[key] || key;
        
        if (value !== null && value !== undefined && value !== '') {
            formatted[normalizedKey] = value;
        }
    });

    return formatted;
}

// =============================================================================
// دوال مساعدة - Utility Functions
// =============================================================================

/**
 * انتظار لفترة محددة
 * @param {number} ms - المللي ثانية
 * @returns {Promise}
 */
function sleep(ms) {
    return new Promise(resolve => setTimeout(resolve, ms));
}

/**
 * إنشاء AWB number منسق
 * @param {string} prefix - البادئة
 * @param {number} number - الرقم
 * @returns {string}
 */
function formatAWBNumber(prefix = 'LUBNGZ', number) {
    if (typeof number !== 'number' || number < 0) {
        throw new Error('رقم AWB يجب أن يكون رقم موجب');
    }
    return `${prefix}${number.toString().padStart(7, '0')}`;
}

/**
 * استخراج رقم AWB من نص
 * @param {string} text - النص المحتوي على AWB
 * @returns {string|null}
 */
function extractAWBNumber(text) {
    if (typeof text !== 'string') return null;
    
    const awbPattern = /[A-Z]{6}\d{7}/g;
    const matches = text.match(awbPattern);
    return matches ? matches[0] : null;
}

/**
 * التحقق من صحة AWB number
 * @param {string} awb - رقم AWB
 * @returns {boolean}
 */
function isValidAWB(awb) {
    if (typeof awb !== 'string') return false;
    return /^[A-Z]{6}\d{7}$/.test(awb);
}

// =============================================================================
// دوال متقدمة - Advanced Functions
// =============================================================================

/**
 * تحديث متعدد للطلبات
 * @param {Array} orders - قائمة الطلبات للتحديث
 * @param {Object} options - خيارات التحديث
 * @returns {Promise<Array>}
 */
async function updateMultipleOrders(orders, options = {}) {
    const {
        concurrent = 3,
        onProgress = null,
        onError = null
    } = options;

    const results = [];
    const errors = [];

    // معالجة الطلبات في مجموعات
    for (let i = 0; i < orders.length; i += concurrent) {
        const batch = orders.slice(i, i + concurrent);
        
        const batchPromises = batch.map(async (order, index) => {
            try {
                const result = await updateShippingData(order.orderNumber, order.shippingData);
                
                if (onProgress) {
                    onProgress({
                        current: i + index + 1,
                        total: orders.length,
                        status: 'success',
                        order: order.orderNumber
                    });
                }
                
                return { success: true, orderNumber: order.orderNumber, data: result };
            } catch (error) {
                const errorInfo = {
                    success: false,
                    orderNumber: order.orderNumber,
                    error: error.message
                };
                
                errors.push(errorInfo);
                
                if (onError) {
                    onError(errorInfo);
                }
                
                if (onProgress) {
                    onProgress({
                        current: i + index + 1,
                        total: orders.length,
                        status: 'error',
                        order: order.orderNumber,
                        error: error.message
                    });
                }
                
                return errorInfo;
            }
        });

        const batchResults = await Promise.all(batchPromises);
        results.push(...batchResults);

        // توقف قصير بين المجموعات
        if (i + concurrent < orders.length) {
            await sleep(500);
        }
    }

    return {
        results,
        errors,
        summary: {
            total: orders.length,
            successful: results.filter(r => r.success).length,
            failed: errors.length
        }
    };
}

/**
 * تحديث مع إعادة تجريب ذكية
 * @param {string} orderNumber - رقم الطلب
 * @param {Object} shippingData - بيانات الشحن
 * @param {Object} retryOptions - خيارات إعادة المحاولة
 * @returns {Promise<Object>}
 */
async function updateWithSmartRetry(orderNumber, shippingData, retryOptions = {}) {
    const {
        maxRetries = 5,
        baseDelay = 1000,
        maxDelay = 30000,
        backoffFactor = 2,
        onRetry = null
    } = retryOptions;

    let lastError;
    
    for (let attempt = 1; attempt <= maxRetries; attempt++) {
        try {
            return await updateShippingData(orderNumber, shippingData, { retries: 1 });
        } catch (error) {
            lastError = error;
            
            if (attempt === maxRetries || !shouldRetry(error)) {
                throw error;
            }

            // حساب التأخير مع backoff
            const delay = Math.min(
                baseDelay * Math.pow(backoffFactor, attempt - 1),
                maxDelay
            );

            if (onRetry) {
                onRetry({
                    attempt,
                    maxRetries,
                    delay,
                    error: error.message,
                    orderNumber
                });
            }

            console.log(`🔄 إعادة المحاولة ${attempt}/${maxRetries} بعد ${delay}ms للطلب: ${orderNumber}`);
            await sleep(delay);
        }
    }

    throw lastError;
}

// =============================================================================
// أمثلة الاستخدام - Usage Examples
// =============================================================================

/**
 * أمثلة على كيفية استخدام الدوال
 */
const examples = {
    // تحديث بسيط
    basicUpdate: async function() {
        try {
            const result = await updateShippingData('ORD-2025-001', {
                external_awb_number: 'LUBNGZ0000001'
            });
            console.log('تم التحديث:', result);
        } catch (error) {
            console.error('خطأ:', error.message);
        }
    },

    // تحديث متعدد الحقول
    multiFieldUpdate: async function() {
        const shippingData = {
            external_awb_number: 'LUBNGZ0000001',
            consignment_number: 'P001234567',
            external_shipping_details: {
                status: 'shipped',
                tracking_url: 'https://track.asyad.com/LUBNGZ0000001'
            }
        };

        try {
            const result = await updateShippingData('ORD-2025-001', shippingData);
            console.log('تم التحديث المتعدد:', result);
        } catch (error) {
            const errorInfo = handleShippingUpdateError(error);
            console.error('تفاصيل الخطأ:', errorInfo);
        }
    },

    // تحديث متعدد الطلبات
    batchUpdate: async function() {
        const orders = [
            { orderNumber: 'ORD-001', shippingData: { external_awb_number: 'AWB001' } },
            { orderNumber: 'ORD-002', shippingData: { external_awb_number: 'AWB002' } },
            { orderNumber: 'ORD-003', shippingData: { external_awb_number: 'AWB003' } }
        ];

        const result = await updateMultipleOrders(orders, {
            concurrent: 2,
            onProgress: (progress) => {
                console.log(`تقدم العمل: ${progress.current}/${progress.total} - ${progress.status}`);
            },
            onError: (error) => {
                console.warn('خطأ في طلب:', error.orderNumber, error.error);
            }
        });

        console.log('ملخص العملية:', result.summary);
    },

    // تحديث مع validation
    validatedUpdate: async function() {
        const shippingData = {
            external_awb_number: 'LUBNGZ0000001',
            consignment_number: 'P001234567'
        };

        // التحقق أولاً
        const validation = validateShippingData(shippingData);
        
        if (!validation.valid) {
            console.error('أخطاء في البيانات:', validation.errors);
            return;
        }

        if (validation.warnings.length > 0) {
            console.warn('تحذيرات:', validation.warnings);
        }

        // التحديث
        try {
            const result = await updateShippingData('ORD-2025-001', shippingData);
            console.log('تم التحديث بنجاح:', result);
        } catch (error) {
            console.error('فشل التحديث:', error.message);
        }
    }
};

// =============================================================================
// تصدير الدوال - Export Functions
// =============================================================================

// للاستخدام في Node.js
if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        // الدوال الأساسية
        updateShippingData,
        updateAWBNumber,
        updateConsignmentNumber,
        updateFullShippingDetails,
        
        // معالجة الأخطاء
        handleShippingUpdateError,
        shouldRetry,
        
        // التحقق والتنسيق
        validateShippingData,
        formatShippingData,
        
        // الدوال المساعدة
        formatAWBNumber,
        extractAWBNumber,
        isValidAWB,
        
        // الدوال المتقدمة
        updateMultipleOrders,
        updateWithSmartRetry,
        
        // الأمثلة
        examples
    };
}

// للاستخدام في المتصفح
if (typeof window !== 'undefined') {
    window.ShippingUpdateAPI = {
        updateShippingData,
        updateAWBNumber,
        updateConsignmentNumber,
        updateFullShippingDetails,
        handleShippingUpdateError,
        shouldRetry,
        validateShippingData,
        formatShippingData,
        formatAWBNumber,
        extractAWBNumber,
        isValidAWB,
        updateMultipleOrders,
        updateWithSmartRetry,
        examples
    };
} 