# 🌍 User Country Detection API - وثيقة تحديد دولة المستخدم تلقائياً

## 📋 نظرة عامة
API مخصص لتحديد دولة المستخدم تلقائياً بناءً على IP address الخاص به، مع التحقق من كون الدولة مدعومة في النظام أم لا.

---

## 🎯 الهدف من API
- **تحديد دولة المستخدم** بناءً على موقعه الجغرافي (IP)
- **التحقق من الدعم** - هل الدولة مدعومة في النظام؟
- **تحسين تجربة المستخدم** - اختيار الدولة تلقائياً
- **توفير معلومات إضافية** مثل المدينة والمنطقة الزمنية

---

## 🔗 Endpoint Details

### **تحديد دولة المستخدم تلقائياً**

```http
GET /api/detect-user-country
```

**Base URL:**
```
https://app.quickly.codes/luban-elgazal/public/api
```



---

## 📡 Request Details

### Headers
```javascript
{
  "Content-Type": "application/json"
}
```

### Authentication
- **لا يتطلب Authentication**
- API مفتوح للجميع

### Parameters
- **لا يتطلب أي parameters**
- يعتمد على IP address التلقائي

---

## 📋 Response Formats

### 1. **دولة مدعومة** ✅

```json
{
  "success": true,
  "message": "تم تحديد دولة المستخدم بنجاح",
  "data": {
    "userIP": "185.60.216.35",
    "detectedCountry": "Saudi Arabia",
    "countryCode": "SA",
    "city": "Riyadh",
    "region": "Ar Riyāḑ",
    "timezone": "Asia/Riyadh",
    "isSupported": true,
    "source": "ip-api"
  }
}
```

### 2. **دولة غير مدعومة** ⚠️

```json
{
  "success": true,
  "message": "تم تحديد الموقع ولكن الدولة غير مدعومة",
  "data": {
    "userIP": "8.8.8.8",
    "detectedCountry": "United States",
    "countryCode": "US",
    "city": "Mountain View",
    "region": "California",
    "isSupported": false,
    "supportedCountries": [
      "Saudi Arabia",
      "United Arab Emirates",
      "Qatar",
      "Bahrain",
      "Oman"
    ],
    "source": "ip-api"
  }
}
```

### 3. **فشل في التحديد** ❌

```json
{
  "success": false,
  "message": "فشل في تحديد دولة المستخدم",
  "error": "Network timeout",
  "data": {
    "userIP": "192.168.1.100",
    "detectedCountry": null,
    "isSupported": false,
    "supportedCountries": [
      "Saudi Arabia",
      "United Arab Emirates",
      "Qatar",
      "Bahrain",
      "Oman"
    ]
  }
}
```

---

## 📊 Response Fields

| Field | Type | Description |
|-------|------|-------------|
| `success` | boolean | حالة نجاح الطلب |
| `message` | string | رسالة وصفية بالعربية |
| `data.userIP` | string | IP address المستخدم |
| `data.detectedCountry` | string/null | اسم الدولة المكتشفة |
| `data.countryCode` | string/null | كود الدولة (ISO) |
| `data.city` | string/null | اسم المدينة |
| `data.region` | string/null | اسم المنطقة/الولاية |
| `data.timezone` | string/null | المنطقة الزمنية |
| `data.isSupported` | boolean | هل الدولة مدعومة؟ |
| `data.supportedCountries` | array | قائمة الدول المدعومة |
| `data.source` | string | مصدر البيانات |
| `error` | string | رسالة الخطأ (في حالة الفشل) |

---

## 🌍 الدول المدعومة

النظام يدعم دول مجلس التعاون الخليجي فقط:

| الدولة | Country Code | 
|--------|--------------|
| 🇸🇦 المملكة العربية السعودية | SA |
| 🇦🇪 دولة الإمارات العربية المتحدة | AE |
| 🇶🇦 دولة قطر | QA |
| 🇧🇭 مملكة البحرين | BH |
| 🇴🇲 سلطنة عُمان | OM |

---

## 💻 Integration Examples

### 1. **JavaScript (Vanilla)**

```javascript
const detectUserCountry = async () => {
  try {
    const response = await fetch('http://localhost:8000/api/detect-user-country', {
      method: 'GET',
      headers: {
        'Content-Type': 'application/json'
      }
    });
    
    if (!response.ok) {
      throw new Error(`HTTP error! status: ${response.status}`);
    }
    
    const result = await response.json();
    
    if (result.success) {
      console.log('🌍 معلومات موقع المستخدم:', result.data);
      
      if (result.data.isSupported) {
        console.log(`✅ المستخدم في دولة مدعومة: ${result.data.detectedCountry}`);
        return {
          success: true,
          isSupported: true,
          country: result.data.detectedCountry,
          countryCode: result.data.countryCode,
          city: result.data.city,
          region: result.data.region,
          timezone: result.data.timezone
        };
      } else {
        console.log(`❌ المستخدم في دولة غير مدعومة: ${result.data.detectedCountry}`);
        return {
          success: true,
          isSupported: false,
          country: result.data.detectedCountry,
          supportedCountries: result.data.supportedCountries
        };
      }
    } else {
      throw new Error(result.message || 'فشل في تحديد دولة المستخدم');
    }
  } catch (error) {
    console.error('❌ خطأ في تحديد دولة المستخدم:', error);
    return {
      success: false,
      error: error.message,
      isSupported: false,
      fallbackCountries: [
        'Saudi Arabia', 'United Arab Emirates', 'Qatar', 'Bahrain', 'Oman'
      ]
    };
  }
};

// الاستخدام
detectUserCountry().then(result => {
  if (result.success && result.isSupported) {
    console.log(`🎉 مرحباً من ${result.country}!`);
    // يمكن الآن جلب مدن هذه الدولة
  } else if (result.success && !result.isSupported) {
    console.log('😔 دولتك غير مدعومة حالياً');
    console.log('الدول المدعومة:', result.supportedCountries);
  } else {
    console.log('⚠️ فشل في تحديد موقعك');
  }
});
```

### 2. **React Hook**

```javascript
import { useState, useEffect } from 'react';

const useUserCountryDetection = () => {
  const [userLocation, setUserLocation] = useState(null);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState(null);

  const detectCountry = async () => {
    setLoading(true);
    setError(null);
    
    try {
      const response = await fetch('http://localhost:8000/api/detect-user-country');
      const result = await response.json();
      
      if (result.success) {
        setUserLocation({
          isSupported: result.data.isSupported,
          country: result.data.detectedCountry,
          countryCode: result.data.countryCode,
          city: result.data.city,
          region: result.data.region,
          timezone: result.data.timezone,
          userIP: result.data.userIP,
          supportedCountries: result.data.supportedCountries || []
        });
      } else {
        setError(result.message);
      }
    } catch (err) {
      setError('فشل في تحديد دولة المستخدم');
      console.error('Error:', err);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    detectCountry();
  }, []);

  return {
    userLocation,
    loading,
    error,
    refetch: detectCountry
  };
};

// استخدام الـ Hook
const MyComponent = () => {
  const { userLocation, loading, error } = useUserCountryDetection();

  if (loading) return <div>جاري تحديد موقعك...</div>;
  if (error) return <div>خطأ: {error}</div>;

  return (
    <div>
      {userLocation && (
        <div>
          <h3>📍 موقعك الحالي</h3>
          <p>الدولة: {userLocation.country}</p>
          <p>المدينة: {userLocation.city}</p>
          <p>مدعومة: {userLocation.isSupported ? '✅ نعم' : '❌ لا'}</p>
        </div>
      )}
    </div>
  );
};
```

### 3. **Vue.js Composition API**

```javascript
import { ref, onMounted } from 'vue';

export function useUserCountryDetection() {
  const userLocation = ref(null);
  const loading = ref(false);
  const error = ref(null);

  const detectCountry = async () => {
    loading.value = true;
    error.value = null;
    
    try {
      const response = await fetch('http://localhost:8000/api/detect-user-country');
      const result = await response.json();
      
      if (result.success) {
        userLocation.value = {
          isSupported: result.data.isSupported,
          country: result.data.detectedCountry,
          countryCode: result.data.countryCode,
          city: result.data.city,
          region: result.data.region,
          timezone: result.data.timezone,
          supportedCountries: result.data.supportedCountries || []
        };
      } else {
        error.value = result.message;
      }
    } catch (err) {
      error.value = 'فشل في تحديد دولة المستخدم';
      console.error('Error:', err);
    } finally {
      loading.value = false;
    }
  };

  onMounted(() => {
    detectCountry();
  });

  return {
    userLocation,
    loading,
    error,
    refetch: detectCountry
  };
}
```

### 4. **jQuery**

```javascript
$(document).ready(function() {
  // تحديد دولة المستخدم
  $.ajax({
    url: 'http://localhost:8000/api/detect-user-country',
    method: 'GET',
    contentType: 'application/json',
    success: function(result) {
      if (result.success) {
        if (result.data.isSupported) {
          $('#user-location').html(`
            <div class="alert alert-success">
              <h4>✅ مرحباً من ${result.data.detectedCountry}!</h4>
              <p>المدينة: ${result.data.city || 'غير محدد'}</p>
              <p>المنطقة الزمنية: ${result.data.timezone || 'غير محدد'}</p>
            </div>
          `);
        } else {
          $('#user-location').html(`
            <div class="alert alert-warning">
              <h4>⚠️ دولتك غير مدعومة</h4>
              <p>أنت في: ${result.data.detectedCountry}</p>
              <p>الدول المدعومة: ${result.data.supportedCountries.join(', ')}</p>
            </div>
          `);
        }
      }
    },
    error: function(xhr, status, error) {
      $('#user-location').html(`
        <div class="alert alert-danger">
          <h4>❌ فشل في تحديد موقعك</h4>
          <p>الرجاء المحاولة لاحقاً</p>
        </div>
      `);
    }
  });
});
```

---

## 🔧 Advanced Usage Patterns

### 1. **Auto-redirect based on location**

```javascript
const handleLocationBasedRedirect = async () => {
  const result = await detectUserCountry();
  
  if (result.success && result.isSupported) {
    // توجيه للصفحة المناسبة حسب الدولة
    const countryRoutes = {
      'Saudi Arabia': '/sa',
      'United Arab Emirates': '/ae',
      'Qatar': '/qa',
      'Bahrain': '/bh',
      'Oman': '/om'
    };
    
    const route = countryRoutes[result.country];
    if (route) {
      window.location.href = route;
    }
  } else {
    // توجيه لصفحة اختيار الدولة
    window.location.href = '/select-country';
  }
};
```

### 2. **Personalized Welcome Message**

```javascript
const showPersonalizedWelcome = async () => {
  const result = await detectUserCountry();
  
  if (result.success && result.isSupported) {
    const welcomeMessages = {
      'Saudi Arabia': 'أهلاً وسهلاً بك من المملكة العربية السعودية 🇸🇦',
      'United Arab Emirates': 'مرحباً بك من دولة الإمارات العربية المتحدة 🇦🇪',
      'Qatar': 'أهلاً بك من دولة قطر 🇶🇦',
      'Bahrain': 'مرحباً بك من مملكة البحرين 🇧🇭',
      'Oman': 'أهلاً بك من سلطنة عُمان 🇴🇲'
    };
    
    const message = welcomeMessages[result.country] || 'مرحباً بك!';
    
    // إظهار رسالة الترحيب
    showNotification(message, 'success');
    
    // تخزين معلومات الدولة في localStorage
    localStorage.setItem('userCountry', JSON.stringify(result));
  }
};
```

### 3. **Currency and Language Setup**

```javascript
const setupUserPreferences = async () => {
  const result = await detectUserCountry();
  
  if (result.success && result.isSupported) {
    const countrySettings = {
      'Saudi Arabia': { currency: 'SAR', language: 'ar', callCode: '+966' },
      'United Arab Emirates': { currency: 'AED', language: 'ar', callCode: '+971' },
      'Qatar': { currency: 'QAR', language: 'ar', callCode: '+974' },
      'Bahrain': { currency: 'BHD', language: 'ar', callCode: '+973' },
      'Oman': { currency: 'OMR', language: 'ar', callCode: '+968' }
    };
    
    const settings = countrySettings[result.country];
    if (settings) {
      // تطبيق الإعدادات
      document.documentElement.setAttribute('lang', settings.language);
      document.querySelector('#currency-display').textContent = settings.currency;
      document.querySelector('#phone-prefix').textContent = settings.callCode;
    }
  }
};
```

---

## ⚙️ Technical Details

### **IP Detection Logic**
```
1. HTTP_CF_CONNECTING_IP (Cloudflare)
2. HTTP_CLIENT_IP (Proxy)
3. HTTP_X_FORWARDED_FOR (Load Balancer)
4. HTTP_X_FORWARDED (Proxy)
5. HTTP_X_CLUSTER_CLIENT_IP (Cluster)
6. HTTP_FORWARDED_FOR (Proxy)
7. HTTP_FORWARDED (Proxy)
8. REMOTE_ADDR (Standard)
```

### **Geolocation Services**
1. **Primary:** ip-api.com (مجاني، سريع)
2. **Fallback:** ipinfo.io (احتياطي موثوق)

### **Caching Strategy**
- **Server-side:** 1 ساعة لكل IP
- **Client-side:** يُنصح بـ 30 دقيقة
- **Cache Key:** `user_country_{MD5(IP)}`

### **Performance**
- **Response Time:** < 2 ثانية
- **Cache Hit:** < 100ms
- **Timeout:** 10 ثواني

---

## 🚨 Error Handling

### **Common Error Scenarios**

1. **Network Timeout**
```json
{
  "success": false,
  "message": "فشل في تحديد دولة المستخدم",
  "error": "Network timeout"
}
```

2. **Invalid IP**
```json
{
  "success": false,
  "message": "فشل في تحديد دولة المستخدم", 
  "error": "Invalid IP address"
}
```

3. **Service Unavailable**
```json
{
  "success": false,
  "message": "فشل في تحديد دولة المستخدم",
  "error": "All IP detection services failed"
}
```

### **Recommended Error Handling**

```javascript
const robustCountryDetection = async () => {
  try {
    const result = await detectUserCountry();
    return result;
  } catch (error) {
    console.warn('Country detection failed, using fallback');
    
    // Fallback: ask user to select
    return {
      success: false,
      isSupported: false,
      requiresUserSelection: true,
      availableCountries: [
        'Saudi Arabia', 'United Arab Emirates', 'Qatar', 'Bahrain', 'Oman'
      ]
    };
  }
};
```

---

## 📈 Usage Analytics

### **What to Track**
- Success rate per country
- Response times
- Cache hit rates
- Failed detection reasons

### **Example Tracking**
```javascript
const trackCountryDetection = async () => {
  const startTime = Date.now();
  const result = await detectUserCountry();
  const endTime = Date.now();
  
  // إرسال إحصائيات
  analytics.track('country_detection', {
    success: result.success,
    isSupported: result.isSupported,
    country: result.country,
    responseTime: endTime - startTime,
    source: result.source
  });
};
```

---

## 🔒 Privacy & Security

### **Privacy Considerations**
- لا يتم تخزين IP addresses بشكل دائم
- البيانات مؤقتة فقط (Cache)
- لا يتم مشاركة البيانات مع طرف ثالث

### **Security Features**
- Rate limiting (قيود على عدد الطلبات)
- IP validation
- Timeout protection
- Fallback mechanisms

---

## 🚀 Best Practices

1. **Always handle failures gracefully**
```javascript
const result = await detectUserCountry().catch(() => ({
  success: false,
  isSupported: false,
  requiresManualSelection: true
}));
```

2. **Cache results locally**
```javascript
const getCachedOrDetect = async () => {
  const cached = localStorage.getItem('userCountry');
  if (cached) {
    const data = JSON.parse(cached);
    const age = Date.now() - data.timestamp;
    if (age < 30 * 60 * 1000) { // 30 minutes
      return data.result;
    }
  }
  
  const result = await detectUserCountry();
  localStorage.setItem('userCountry', JSON.stringify({
    result,
    timestamp: Date.now()
  }));
  
  return result;
};
```

3. **Provide manual override**
```javascript
const allowManualCountrySelection = () => {
  // Always provide option to change country manually
  document.getElementById('change-country-btn').style.display = 'block';
};
```

---

## 📞 Support & Troubleshooting

### **Common Issues**

| Issue | Solution |
|-------|----------|
| Always returns "United States" | Server behind proxy - check IP detection |
| Slow response | Check network/DNS settings |
| Always unsupported | Verify supported countries list |
| Cache not working | Check browser storage permissions |

### **Debug Mode**
```javascript
const debugCountryDetection = async () => {
  console.log('🔍 Starting country detection...');
  
  const result = await fetch('http://localhost:8000/api/detect-user-country');
  const data = await result.json();
  
  console.log('📍 Detection result:', data);
  console.log('🌐 User IP:', data.data?.userIP);
  console.log('🏳️ Detected country:', data.data?.detectedCountry);
  console.log('✅ Is supported:', data.data?.isSupported);
  console.log('📡 Source:', data.data?.source);
  
  return data;
};
```

---

## 📋 Checklist للتطبيق

- [ ] تطبيق الـ API في الصفحة الرئيسية
- [ ] إضافة معالجة للأخطاء
- [ ] تنفيذ Caching محلي
- [ ] إضافة خيار تغيير الدولة يدوياً
- [ ] اختبار مع VPN/Proxy
- [ ] إضافة Loading states
- [ ] تتبع الإحصائيات
- [ ] اختبار Performance
- [ ] إضافة Fallback UI

---

**آخر تحديث:** يناير 2025  
**إصدار الوثيقة:** 1.0  
**المطور:** Backend Team 