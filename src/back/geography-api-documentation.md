# 🌍 وثيقة Geography APIs - Backend Documentation

## 📋 نظرة عامة
تتيح هذه الـ APIs للفرونت إند جلب بيانات الدول والمناطق/المدن المدعومة في النظام. تم تطوير هذه الـ APIs لتكون بديلاً عن الاتصال المباشر بالـ API الخارجي.

---

## 🔗 Base URL
```
https://app.quickly.codes/luban-elgazal/public/api
```


```

---

## 🌍 المنطقة المدعومة
النظام يدعم دول مجلس التعاون الخليجي فقط:
- 🇸🇦 المملكة العربية السعودية
- 🇦🇪 دولة الإمارات العربية المتحدة  
- 🇶🇦 دولة قطر
- 🇧🇭 مملكة البحرين
- 🇴🇲 سلطنة عُمان

---

## 📡 Available Endpoints

### 1. 🏛️ جلب جميع الدول المدعومة

**Endpoint:**
```http
GET /countries
```

**Headers:**
```javascript
{
  "Content-Type": "application/json"
}
```

**لا يتطلب Authentication**

**Response Format:**
```json
{
  "success": true,
  "message": "تم جلب الدول بنجاح",
  "data": {
    "countryList": [
      {
        "countryName": "Saudi Arabia",
        "countryCode": "SA", 
        "countryCallCode": "966",
        "countryCurrency": "SAR"
      },
      {
        "countryName": "United Arab Emirates",
        "countryCode": "AE",
        "countryCallCode": "971", 
        "countryCurrency": "AED"
      },
      {
        "countryName": "Qatar",
        "countryCode": "QA",
        "countryCallCode": "974",
        "countryCurrency": "QAR"
      },
      {
        "countryName": "Bahrain",
        "countryCode": "BH",
        "countryCallCode": "973",
        "countryCurrency": "BHD"
      },
      {
        "countryName": "Oman",
        "countryCode": "OM",
        "countryCallCode": "968",
        "countryCurrency": "OMR"
      }
    ]
  },
  "fallback": true
}
```

**JavaScript Example:**
```javascript
const getCountries = async () => {
  try {
    const response = await fetch('http://localhost:8000/api/countries', {
      method: 'GET',
      headers: {
        'Content-Type': 'application/json'
      }
    });
    
    const result = await response.json();
    
    if (result.success) {
      console.log('Countries:', result.data.countryList);
      return result.data.countryList;
    } else {
      throw new Error(result.message || 'Failed to fetch countries');
    }
  } catch (error) {
    console.error('Error fetching countries:', error);
    throw error;
  }
};
```

---

### 2. 🏙️ جلب مدن/مناطق دولة معينة

**Endpoint:**
```http
GET /countries/{countryName}/cities
```

**Parameters:**
- `countryName` (string, required): اسم الدولة (يجب URL encoding)

**Valid Country Names:**
- `Saudi Arabia` → `Saudi%20Arabia`
- `United Arab Emirates` → `United%20Arab%20Emirates`
- `Qatar` → `Qatar`
- `Bahrain` → `Bahrain`
- `Oman` → `Oman`

**Headers:**
```javascript
{
  "Content-Type": "application/json"
}
```

**لا يتطلب Authentication**

**Response Format (Saudi Arabia Example):**
```json
{
  "success": true,
  "message": "تم جلب المدن بنجاح",
  "data": {
    "city_001": {
      "name": "Riyadh",
      "name_ar": "الرياض", 
      "name_en": "Riyadh",
      "latitude": "24.7136",
      "longitude": "46.6753",
      "cca2": "SA",
      "adm0name": "Saudi Arabia",
      "pop_max": 6506700
    },
    "city_002": {
      "name": "Jeddah",
      "name_ar": "جدة",
      "name_en": "Jeddah", 
      "latitude": "21.4858",
      "longitude": "39.1925",
      "cca2": "SA",
      "adm0name": "Saudi Arabia",
      "pop_max": 3430697
    },
    "city_003": {
      "name": "Mecca",
      "name_ar": "مكة المكرمة",
      "name_en": "Mecca",
      "latitude": "21.3891", 
      "longitude": "39.8579",
      "cca2": "SA",
      "adm0name": "Saudi Arabia",
      "pop_max": 1675368
    },
    "city_004": {
      "name": "Medina",
      "name_ar": "المدينة المنورة",
      "name_en": "Medina",
      "latitude": "24.5247",
      "longitude": "39.5692",
      "cca2": "SA", 
      "adm0name": "Saudi Arabia",
      "pop_max": 1180770
    },
    "city_005": {
      "name": "Dammam",
      "name_ar": "الدمام",
      "name_en": "Dammam",
      "latitude": "26.4207",
      "longitude": "50.0888",
      "cca2": "SA",
      "adm0name": "Saudi Arabia",
      "pop_max": 903312
    }
  },
  "fallback": true
}
```

**Response Format (UAE Example):**
```json
{
  "success": true,
  "message": "تم جلب المدن بنجاح", 
  "data": {
    "city_001": {
      "name": "Dubai",
      "name_ar": "دبي",
      "name_en": "Dubai",
      "latitude": "25.2048",
      "longitude": "55.2708",
      "cca2": "AE",
      "adm0name": "United Arab Emirates",
      "pop_max": 2833000
    },
    "city_002": {
      "name": "Abu Dhabi", 
      "name_ar": "أبوظبي",
      "name_en": "Abu Dhabi",
      "latitude": "24.4539",
      "longitude": "54.3773",
      "cca2": "AE",
      "adm0name": "United Arab Emirates",
      "pop_max": 1420000
    },
    "city_003": {
      "name": "Sharjah",
      "name_ar": "الشارقة", 
      "name_en": "Sharjah",
      "latitude": "25.3463",
      "longitude": "55.4209",
      "cca2": "AE",
      "adm0name": "United Arab Emirates",
      "pop_max": 1274749
    },
    "city_004": {
      "name": "Ajman",
      "name_ar": "عجمان",
      "name_en": "Ajman",
      "latitude": "25.4052",
      "longitude": "55.4815",
      "cca2": "AE",
      "adm0name": "United Arab Emirates",
      "pop_max": 490035
    }
  },
  "fallback": true
}
```

**JavaScript Example:**
```javascript
const getCities = async (countryName) => {
  try {
    // URL encode the country name
    const encodedCountryName = encodeURIComponent(countryName);
    
    const response = await fetch(`http://localhost:8000/api/countries/${encodedCountryName}/cities`, {
      method: 'GET',
      headers: {
        'Content-Type': 'application/json'
      }
    });
    
    const result = await response.json();
    
    if (result.success) {
      console.log(`Cities for ${countryName}:`, result.data);
      return result.data;
    } else {
      throw new Error(result.message || 'Failed to fetch cities');
    }
  } catch (error) {
    console.error(`Error fetching cities for ${countryName}:`, error);
    throw error;
  }
};

// Usage examples:
getCities('Saudi Arabia');
getCities('United Arab Emirates'); 
getCities('Qatar');
getCities('Bahrain');
getCities('Oman');
```

---

### 3. 🌐 تحديد دولة المستخدم تلقائياً

**Endpoint:**
```http
GET /detect-user-country
```

**Headers:**
```javascript
{
  "Content-Type": "application/json"
}
```

**لا يتطلب Authentication**

**الوصف:**
يحدد دولة المستخدم تلقائياً بناءً على IP address الخاص به ويتحقق من كونها مدعومة في النظام أم لا.

**Response Format (دولة مدعومة):**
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

**Response Format (دولة غير مدعومة):**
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

**Response Format (فشل في التحديد):**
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

**JavaScript Example:**
```javascript
const detectUserCountry = async () => {
  try {
    const response = await fetch('http://localhost:8000/api/detect-user-country', {
      method: 'GET',
      headers: {
        'Content-Type': 'application/json'
      }
    });
    
    const result = await response.json();
    
    if (result.success) {
      console.log('User location:', result.data);
      
      if (result.data.isSupported) {
        console.log(`✅ المستخدم في دولة مدعومة: ${result.data.detectedCountry}`);
        // يمكن تحميل مدن هذه الدولة مباشرة
        return {
          isSupported: true,
          country: result.data.detectedCountry,
          countryCode: result.data.countryCode,
          city: result.data.city
        };
      } else {
        console.log(`❌ المستخدم في دولة غير مدعومة: ${result.data.detectedCountry}`);
        return {
          isSupported: false,
          country: result.data.detectedCountry,
          supportedCountries: result.data.supportedCountries
        };
      }
    } else {
      throw new Error(result.message || 'Failed to detect user country');
    }
  } catch (error) {
    console.error('Error detecting user country:', error);
    throw error;
  }
};

// Usage example:
detectUserCountry().then(result => {
  if (result.isSupported) {
    // تحميل مدن الدولة المكتشفة
    getCities(result.country);
  } else {
    // إظهار قائمة الدول المدعومة للمستخدم
    console.log('Available countries:', result.supportedCountries);
  }
});
```

**ملاحظات مهمة:**
- الخدمة تستخدم ip-api.com كمصدر أساسي و ipinfo.io كمصدر احتياطي
- البيانات تُحفظ في الذاكرة المؤقتة لمدة ساعة واحدة لكل IP
- في حالة localhost، يتم استخدام IP تجريبي للاختبار
- يدعم الكشف عن الـ IP الحقيقي خلف Proxy/Load Balancer

---

### 4. 🗑️ مسح Cache البيانات (إختياري للإدارة)

**Endpoint:**
```http
DELETE /geography/cache
```

**Headers:**
```javascript
{
  "Content-Type": "application/json"
}
```

**لا يتطلب Authentication**

**Response Format:**
```json
{
  "success": true,
  "message": "تم مسح الذاكرة المؤقتة بنجاح"
}
```

**JavaScript Example:**
```javascript
const clearGeographyCache = async () => {
  try {
    const response = await fetch('http://localhost:8000/api/geography/cache', {
      method: 'DELETE',
      headers: {
        'Content-Type': 'application/json'
      }
    });
    
    const result = await response.json();
    
    if (result.success) {
      console.log('Cache cleared successfully');
      return true;
    } else {
      throw new Error(result.message || 'Failed to clear cache');
    }
  } catch (error) {
    console.error('Error clearing geography cache:', error);
    throw error;
  }
};
```

---

## 🔄 معالجة البيانات والتحويل

### تحويل مدن الاستجابة من Object إلى Array:

```javascript
const processCitiesResponse = (citiesData) => {
  if (!citiesData || typeof citiesData !== 'object') {
    return [];
  }
  
  return Object.keys(citiesData).map(cityId => ({
    id: cityId,
    name: citiesData[cityId].name,
    nameAr: citiesData[cityId].name_ar,
    nameEn: citiesData[cityId].name_en,
    latitude: parseFloat(citiesData[cityId].latitude),
    longitude: parseFloat(citiesData[cityId].longitude),
    countryCode: citiesData[cityId].cca2,
    countryName: citiesData[cityId].adm0name,
    population: citiesData[cityId].pop_max,
    ...citiesData[cityId]
  }));
};

// Usage:
const citiesResponse = await getCities('Saudi Arabia');
const citiesArray = processCitiesResponse(citiesResponse);
console.log('Cities as array:', citiesArray);
```

---

## ⚠️ Error Handling

### أنواع الأخطاء المتوقعة:

#### 1. **خطأ شبكة:**
```json
{
  "success": false,
  "message": "Network Error",
  "error": "Failed to fetch"
}
```

#### 2. **دولة غير موجودة:**
```json
{
  "success": false,
  "message": "الدولة المطلوبة غير موجودة", 
  "error": "Country not found"
}
```

#### 3. **خطأ خادم:**
```json
{
  "success": false,
  "message": "خطأ في الخادم",
  "error": "Internal Server Error"
}
```

### مثال شامل لمعالجة الأخطاء:

```javascript
const fetchCountriesWithErrorHandling = async () => {
  try {
    const response = await fetch('http://localhost:8000/api/countries');
    
    // Check if response is ok
    if (!response.ok) {
      throw new Error(`HTTP error! status: ${response.status}`);
    }
    
    const result = await response.json();
    
    if (result.success) {
      return {
        success: true,
        data: result.data.countryList,
        fallback: result.fallback || false
      };
    } else {
      return {
        success: false,
        error: result.message || 'Unknown error occurred'
      };
    }
  } catch (error) {
    console.error('Error fetching countries:', error);
    
    // Return fallback data in case of total failure
    return {
      success: false,
      error: error.message,
      fallbackData: [
        { countryName: "Saudi Arabia", countryCode: "SA", countryCallCode: "966", countryCurrency: "SAR" },
        { countryName: "United Arab Emirates", countryCode: "AE", countryCallCode: "971", countryCurrency: "AED" },
        { countryName: "Qatar", countryCode: "QA", countryCallCode: "974", countryCurrency: "QAR" },
        { countryName: "Bahrain", countryCode: "BH", countryCallCode: "973", countryCurrency: "BHD" },
        { countryName: "Oman", countryCode: "OM", countryCallCode: "968", countryCurrency: "OMR" }
      ]
    };
  }
};
```

---

## 🎯 أمثلة كاملة للاستخدام

### مثال Smart Component (كشف تلقائي للدولة):

```javascript
import { useState, useEffect } from 'react';

const SmartGeographyComponent = () => {
  const [userLocation, setUserLocation] = useState(null);
  const [countries, setCountries] = useState([]);
  const [cities, setCities] = useState([]);
  const [selectedCountry, setSelectedCountry] = useState('');
  const [selectedCity, setSelectedCity] = useState('');
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState(null);

  useEffect(() => {
    initializeComponent();
  }, []);

  const initializeComponent = async () => {
    setLoading(true);
    setError(null);
    
    try {
      // تحديد دولة المستخدم أولاً
      const userCountryResponse = await fetch('http://localhost:8000/api/detect-user-country');
      const userCountryResult = await userCountryResponse.json();
      
      if (userCountryResult.success) {
        setUserLocation(userCountryResult.data);
        
        if (userCountryResult.data.isSupported) {
          // المستخدم في دولة مدعومة - جلب مدنها مباشرة
          setSelectedCountry(userCountryResult.data.detectedCountry);
          await fetchCities(userCountryResult.data.detectedCountry);
          
          // اختيار المدينة المكتشفة إذا كانت متاحة
          if (userCountryResult.data.city) {
            setSelectedCity(userCountryResult.data.city);
          }
        }
      }
      
      // جلب قائمة جميع الدول المدعومة
      await fetchCountries();
      
    } catch (err) {
      setError('فشل في تحميل البيانات');
      console.error('Initialization error:', err);
    } finally {
      setLoading(false);
    }
  };

  const fetchCountries = async () => {
    try {
      const response = await fetch('http://localhost:8000/api/countries');
      const result = await response.json();
      
      if (result.success) {
        setCountries(result.data.countryList);
      }
    } catch (err) {
      console.error('Error fetching countries:', err);
    }
  };

  const fetchCities = async (countryName) => {
    if (!countryName) return;
    
    try {
      const encodedCountryName = encodeURIComponent(countryName);
      const response = await fetch(`http://localhost:8000/api/countries/${encodedCountryName}/cities`);
      const result = await response.json();
      
      if (result.success) {
        const citiesArray = Object.keys(result.data).map(cityId => ({
          id: cityId,
          ...result.data[cityId]
        }));
        setCities(citiesArray);
      }
    } catch (err) {
      console.error('Error fetching cities:', err);
    }
  };

  const handleCountryChange = async (countryName) => {
    setSelectedCountry(countryName);
    setSelectedCity('');
    setCities([]);
    
    if (countryName) {
      await fetchCities(countryName);
    }
  };

  const isUserCountry = (countryName) => {
    return userLocation?.detectedCountry === countryName;
  };

  return (
    <div className="geography-component">
      <h2>اختر الدولة والمدينة</h2>
      
      {loading && <div className="loading">جاري التحميل...</div>}
      {error && <div className="error">{error}</div>}
      
      {/* معلومات الموقع المكتشف */}
      {userLocation && (
        <div className="user-location-info">
          <h3>📍 موقعك الحالي</h3>
          {userLocation.isSupported ? (
            <div className="supported-location">
              <span className="country">🇸🇦 {userLocation.detectedCountry}</span>
              {userLocation.city && <span className="city">📍 {userLocation.city}</span>}
              <span className="status">✅ دولة مدعومة</span>
            </div>
          ) : (
            <div className="unsupported-location">
              <span className="country">🌍 {userLocation.detectedCountry || 'غير محدد'}</span>
              <span className="status">❌ دولة غير مدعومة</span>
            </div>
          )}
        </div>
      )}
      
      {/* اختيار الدولة */}
      <div className="form-group">
        <label>اختر الدولة:</label>
        <select 
          value={selectedCountry} 
          onChange={(e) => handleCountryChange(e.target.value)}
          disabled={loading}
        >
          <option value="">اختر الدولة</option>
          {countries.map(country => (
            <option 
              key={country.countryCode} 
              value={country.countryName}
              className={isUserCountry(country.countryName) ? 'user-country' : ''}
            >
              {country.countryName} 
              {isUserCountry(country.countryName) && ' (موقعك الحالي)'}
            </option>
          ))}
        </select>
      </div>

      {/* اختيار المدينة */}
      {selectedCountry && cities.length > 0 && (
        <div className="form-group">
          <label>اختر المدينة:</label>
          <select 
            value={selectedCity} 
            onChange={(e) => setSelectedCity(e.target.value)}
            disabled={loading}
          >
            <option value="">اختر المدينة</option>
            {cities.map(city => (
              <option key={city.id} value={city.name_en}>
                {city.name_ar} - {city.name_en}
                {userLocation?.city === city.name && ' (موقعك الحالي)'}
              </option>
            ))}
          </select>
        </div>
      )}

      {/* النتيجة النهائية */}
      {selectedCountry && selectedCity && (
        <div className="result">
          <h3>✅ تم الاختيار:</h3>
          <p>الدولة: {selectedCountry}</p>
          <p>المدينة: {selectedCity}</p>
        </div>
      )}
    </div>
  );
};

export default SmartGeographyComponent;
```

### مثال React/Vue Component:

```javascript
import { useState, useEffect } from 'react';

const GeographyComponent = () => {
  const [countries, setCountries] = useState([]);
  const [cities, setCities] = useState([]);
  const [selectedCountry, setSelectedCountry] = useState('');
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState(null);

  // جلب الدول عند تحميل المكون
  useEffect(() => {
    fetchCountries();
  }, []);

  const fetchCountries = async () => {
    setLoading(true);
    setError(null);
    
    try {
      const response = await fetch('http://localhost:8000/api/countries');
      const result = await response.json();
      
      if (result.success) {
        setCountries(result.data.countryList);
      } else {
        setError(result.message);
      }
    } catch (err) {
      setError('خطأ في جلب الدول');
      console.error('Error:', err);
    } finally {
      setLoading(false);
    }
  };

  const fetchCities = async (countryName) => {
    if (!countryName) return;
    
    setLoading(true);
    setError(null);
    
    try {
      const encodedCountryName = encodeURIComponent(countryName);
      const response = await fetch(`http://localhost:8000/api/countries/${encodedCountryName}/cities`);
      const result = await response.json();
      
      if (result.success) {
        // تحويل البيانات من object إلى array
        const citiesArray = Object.keys(result.data).map(cityId => ({
          id: cityId,
          ...result.data[cityId]
        }));
        setCities(citiesArray);
      } else {
        setError(result.message);
      }
    } catch (err) {
      setError('خطأ في جلب المدن');
      console.error('Error:', err);
    } finally {
      setLoading(false);
    }
  };

  const handleCountryChange = (countryName) => {
    setSelectedCountry(countryName);
    setCities([]);
    if (countryName) {
      fetchCities(countryName);
    }
  };

  return (
    <div>
      <h2>اختر الدولة والمدينة</h2>
      
      {loading && <p>جاري التحميل...</p>}
      {error && <p style={{color: 'red'}}>خطأ: {error}</p>}
      
      {/* قائمة الدول */}
      <select 
        value={selectedCountry} 
        onChange={(e) => handleCountryChange(e.target.value)}
        disabled={loading}
      >
        <option value="">اختر الدولة</option>
        {countries.map(country => (
          <option key={country.countryCode} value={country.countryName}>
            {country.countryName}
          </option>
        ))}
      </select>

      {/* قائمة المدن */}
      {selectedCountry && (
        <select disabled={loading || cities.length === 0}>
          <option value="">اختر المدينة</option>
          {cities.map(city => (
            <option key={city.id} value={city.name_en}>
              {city.name_ar} - {city.name_en}
            </option>
          ))}
        </select>
      )}
    </div>
  );
};

export default GeographyComponent;
```

---

## 💡 نصائح للاستخدام الأمثل

### 1. **Caching على مستوى الفرونت:**
```javascript
// بسيط cache implementation
const cache = new Map();
const CACHE_DURATION = 30 * 60 * 1000; // 30 دقيقة

const fetchWithCache = async (url, cacheKey) => {
  const cached = cache.get(cacheKey);
  
  if (cached && Date.now() - cached.timestamp < CACHE_DURATION) {
    return cached.data;
  }
  
  const response = await fetch(url);
  const data = await response.json();
  
  cache.set(cacheKey, {
    data,
    timestamp: Date.now()
  });
  
  return data;
};

// الاستخدام:
const countries = await fetchWithCache(
  'http://localhost:8000/api/countries', 
  'countries'
);
```

### 2. **معالجة حالة Fallback:**
```javascript
const handleResponse = (response) => {
  if (response.fallback) {
    // إظهار تنبيه للمستخدم أن البيانات قد تكون قديمة
    console.warn('البيانات المعروضة من المصدر الاحتياطي');
    showWarning('البيانات قد تكون غير محدثة');
  }
  
  return response.data;
};
```

### 3. **Retry Logic:**
```javascript
const fetchWithRetry = async (url, maxRetries = 3) => {
  for (let i = 0; i < maxRetries; i++) {
    try {
      const response = await fetch(url);
      if (response.ok) {
        return await response.json();
      }
      throw new Error(`HTTP ${response.status}`);
    } catch (error) {
      if (i === maxRetries - 1) throw error;
      
      // انتظار قبل المحاولة التالية
      await new Promise(resolve => setTimeout(resolve, 1000 * (i + 1)));
    }
  }
};
```

---

## 📚 Data Structure Reference

### Country Object:
```typescript
interface Country {
  countryName: string;      // "Saudi Arabia"
  countryCode: string;      // "SA" 
  countryCallCode: string;  // "966"
  countryCurrency: string;  // "SAR"
}
```

### City Object:
```typescript
interface City {
  name: string;          // "Riyadh"
  name_ar: string;       // "الرياض"
  name_en: string;       // "Riyadh"
  latitude: string;      // "24.7136"
  longitude: string;     // "46.6753"
  cca2: string;          // "SA"
  adm0name: string;      // "Saudi Arabia"
  pop_max: number;       // 6506700
}
```

### API Response:
```typescript
interface ApiResponse<T> {
  success: boolean;
  message: string;
  data: T;
  fallback?: boolean;
  error?: string;
}
```

---

## 🚀 Integration Checklist

- [ ] تأكد من وجود Base URL صحيح
- [ ] اختبر جلب الدول
- [ ] اختبر جلب المدن لكل دولة  
- [ ] تنفيذ معالجة الأخطاء
- [ ] إضافة Loading states
- [ ] تنفيذ Caching (اختياري)
- [ ] اختبار حالة Fallback data
- [ ] التأكد من URL encoding للدول
- [ ] إضافة User feedback للأخطاء

---

## 📞 للدعم

في حالة وجود مشاكل أو استفسارات، يرجى التواصل مع فريق الـ Backend.

**آخر تحديث:** يناير 2025  
**إصدار الوثيقة:** 1.0 