/**
 * Geography API Helper - Frontend Integration
 * 
 * ملف مساعد للتعامل مع APIs الجغرافيا
 * يحتوي على جميع الوظائف الجاهزة للاستخدام
 * 
 * @version 1.0
 * @author Backend Team
 */

// Configuration
const GEOGRAPHY_CONFIG = {
  baseUrl: 'http://localhost:8000/api', // غيّر هذا في Production
  endpoints: {
    countries: '/countries',
    cities: '/countries/{countryName}/cities',
    detectUserCountry: '/detect-user-country',
    clearCache: '/geography/cache'
  },
  cache: {
    duration: 30 * 60 * 1000, // 30 دقيقة
    enabled: true
  }
};

// Simple cache implementation
const cache = new Map();

// Helper function for cache management
const getCachedData = (key) => {
  if (!GEOGRAPHY_CONFIG.cache.enabled) return null;
  
  const cached = cache.get(key);
  if (cached && Date.now() - cached.timestamp < GEOGRAPHY_CONFIG.cache.duration) {
    return cached.data;
  }
  return null;
};

const setCachedData = (key, data) => {
  if (!GEOGRAPHY_CONFIG.cache.enabled) return;
  
  cache.set(key, {
    data,
    timestamp: Date.now()
  });
};

/**
 * جلب جميع الدول المدعومة
 * @returns {Promise<Array>} قائمة الدول
 */
const getCountries = async () => {
  const cacheKey = 'geography_countries';
  
  // Check cache first
  const cachedData = getCachedData(cacheKey);
  if (cachedData) {
    console.log('🗄️ جلب الدول من الذاكرة المؤقتة');
    return cachedData;
  }

  try {
    console.log('🌐 جاري جلب الدول من الخادم...');
    
    const response = await fetch(`${GEOGRAPHY_CONFIG.baseUrl}${GEOGRAPHY_CONFIG.endpoints.countries}`, {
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
      const countries = result.data.countryList;
      
      // Cache the data
      setCachedData(cacheKey, countries);
      
      if (result.fallback) {
        console.warn('⚠️ البيانات المعروضة من المصدر الاحتياطي');
      }
      
      console.log('✅ تم جلب الدول بنجاح');
      return countries;
    } else {
      throw new Error(result.message || 'فشل في جلب الدول');
    }
  } catch (error) {
    console.error('❌ خطأ في جلب الدول:', error);
    
    // Return fallback data
    console.warn('🔄 استخدام البيانات الاحتياطية للدول');
    return getFallbackCountries();
  }
};

/**
 * جلب مدن/مناطق دولة معينة
 * @param {string} countryName - اسم الدولة
 * @returns {Promise<Array>} قائمة المدن كـ Array
 */
const getCities = async (countryName) => {
  if (!countryName || typeof countryName !== 'string') {
    throw new Error('اسم الدولة مطلوب');
  }

  const cacheKey = `geography_cities_${countryName.toLowerCase().replace(/\s+/g, '_')}`;
  
  // Check cache first
  const cachedData = getCachedData(cacheKey);
  if (cachedData) {
    console.log(`🗄️ جلب مدن ${countryName} من الذاكرة المؤقتة`);
    return cachedData;
  }

  try {
    console.log(`🌐 جاري جلب مدن ${countryName} من الخادم...`);
    
    const encodedCountryName = encodeURIComponent(countryName);
    const url = `${GEOGRAPHY_CONFIG.baseUrl}${GEOGRAPHY_CONFIG.endpoints.cities.replace('{countryName}', encodedCountryName)}`;
    
    const response = await fetch(url, {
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
      // Convert object to array
      const citiesArray = processCitiesResponse(result.data);
      
      // Cache the data
      setCachedData(cacheKey, citiesArray);
      
      if (result.fallback) {
        console.warn(`⚠️ مدن ${countryName} من المصدر الاحتياطي`);
      }
      
      console.log(`✅ تم جلب مدن ${countryName} بنجاح`);
      return citiesArray;
    } else {
      throw new Error(result.message || `فشل في جلب مدن ${countryName}`);
    }
  } catch (error) {
    console.error(`❌ خطأ في جلب مدن ${countryName}:`, error);
    
    // Return fallback data
    console.warn(`🔄 استخدام البيانات الاحتياطية لمدن ${countryName}`);
    return getFallbackCities(countryName);
  }
};

/**
 * تحويل استجابة المدن من Object إلى Array
 * @param {Object} citiesData - بيانات المدن كـ Object
 * @returns {Array} قائمة المدن كـ Array
 */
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
    // Include all original data
    ...citiesData[cityId]
  }));
};

/**
 * تحديد دولة المستخدم تلقائياً بناءً على IP
 * @returns {Promise<Object>} معلومات دولة المستخدم
 */
const detectUserCountry = async () => {
  const cacheKey = 'user_detected_country';
  
  // Check cache first
  const cachedData = getCachedData(cacheKey);
  if (cachedData) {
    console.log('🗄️ جلب دولة المستخدم من الذاكرة المؤقتة');
    return cachedData;
  }

  try {
    console.log('🌐 جاري تحديد دولة المستخدم...');
    
    const response = await fetch(`${GEOGRAPHY_CONFIG.baseUrl}${GEOGRAPHY_CONFIG.endpoints.detectUserCountry}`, {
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
      const userData = {
        isSupported: result.data.isSupported,
        country: result.data.detectedCountry,
        countryCode: result.data.countryCode,
        city: result.data.city,
        region: result.data.region,
        timezone: result.data.timezone,
        userIP: result.data.userIP,
        source: result.data.source,
        supportedCountries: result.data.supportedCountries || []
      };
      
      // Cache the data for shorter duration (1 hour like backend)
      setCachedData(cacheKey, userData);
      
      if (userData.isSupported) {
        console.log(`✅ تم تحديد دولة المستخدم: ${userData.country}`);
      } else {
        console.warn(`⚠️ دولة المستخدم غير مدعومة: ${userData.country}`);
      }
      
      return userData;
    } else {
      throw new Error(result.message || 'فشل في تحديد دولة المستخدم');
    }
  } catch (error) {
    console.error('❌ خطأ في تحديد دولة المستخدم:', error);
    
    // Return fallback data
    return {
      isSupported: false,
      country: null,
      countryCode: null,
      city: null,
      region: null,
      timezone: null,
      userIP: null,
      source: 'fallback',
      supportedCountries: getValidCountryNames(),
      error: error.message
    };
  }
};

/**
 * تحديد دولة المستخدم وجلب مدنها تلقائياً (إذا كانت مدعومة)
 * @returns {Promise<Object>} معلومات الدولة والمدن
 */
const detectUserCountryAndCities = async () => {
  try {
    console.log('🔍 جاري تحديد دولة المستخدم وجلب مدنها...');
    
    const userLocation = await detectUserCountry();
    
    if (userLocation.isSupported && userLocation.country) {
      console.log('📍 جاري جلب مدن الدولة المكتشفة...');
      const cities = await getCities(userLocation.country);
      
      return {
        ...userLocation,
        cities: cities,
        hasCities: cities.length > 0
      };
    } else {
      return {
        ...userLocation,
        cities: [],
        hasCities: false
      };
    }
  } catch (error) {
    console.error('❌ خطأ في تحديد الدولة وجلب المدن:', error);
    
    return {
      isSupported: false,
      country: null,
      cities: [],
      hasCities: false,
      supportedCountries: getValidCountryNames(),
      error: error.message
    };
  }
};

/**
 * مسح ذاكرة التخزين المؤقت (Cache)
 * @returns {Promise<boolean>} نجح أم لا
 */
const clearGeographyCache = async () => {
  try {
    console.log('🗑️ جاري مسح الذاكرة المؤقتة...');
    
    const response = await fetch(`${GEOGRAPHY_CONFIG.baseUrl}${GEOGRAPHY_CONFIG.endpoints.clearCache}`, {
      method: 'DELETE',
      headers: {
        'Content-Type': 'application/json'
      }
    });

    if (!response.ok) {
      throw new Error(`HTTP error! status: ${response.status}`);
    }

    const result = await response.json();

    if (result.success) {
      // Clear local cache too
      cache.clear();
      console.log('✅ تم مسح الذاكرة المؤقتة بنجاح');
      return true;
    } else {
      throw new Error(result.message || 'فشل في مسح الذاكرة المؤقتة');
    }
  } catch (error) {
    console.error('❌ خطأ في مسح الذاكرة المؤقتة:', error);
    return false;
  }
};

/**
 * مسح الذاكرة المؤقتة المحلية فقط
 */
const clearLocalCache = () => {
  cache.clear();
  console.log('🗑️ تم مسح الذاكرة المؤقتة المحلية');
};

/**
 * البيانات الاحتياطية للدول
 * @returns {Array} قائمة الدول الاحتياطية
 */
const getFallbackCountries = () => {
  return [
    {
      countryName: "Saudi Arabia",
      countryCode: "SA",
      countryCallCode: "966",
      countryCurrency: "SAR"
    },
    {
      countryName: "United Arab Emirates",
      countryCode: "AE",
      countryCallCode: "971",
      countryCurrency: "AED"
    },
    {
      countryName: "Qatar",
      countryCode: "QA",
      countryCallCode: "974",
      countryCurrency: "QAR"
    },
    {
      countryName: "Bahrain",
      countryCode: "BH",
      countryCallCode: "973",
      countryCurrency: "BHD"
    },
    {
      countryName: "Oman",
      countryCode: "OM",
      countryCallCode: "968",
      countryCurrency: "OMR"
    }
  ];
};

/**
 * البيانات الاحتياطية للمدن
 * @param {string} countryName - اسم الدولة
 * @returns {Array} قائمة المدن الاحتياطية
 */
const getFallbackCities = (countryName) => {
  const fallbackData = {
    'Saudi Arabia': [
      {
        id: 'city_001',
        name: 'Riyadh',
        nameAr: 'الرياض',
        nameEn: 'Riyadh',
        latitude: 24.7136,
        longitude: 46.6753,
        countryCode: 'SA',
        countryName: 'Saudi Arabia',
        population: 6506700
      },
      {
        id: 'city_002',
        name: 'Jeddah',
        nameAr: 'جدة',
        nameEn: 'Jeddah',
        latitude: 21.4858,
        longitude: 39.1925,
        countryCode: 'SA',
        countryName: 'Saudi Arabia',
        population: 3430697
      },
      {
        id: 'city_003',
        name: 'Mecca',
        nameAr: 'مكة المكرمة',
        nameEn: 'Mecca',
        latitude: 21.3891,
        longitude: 39.8579,
        countryCode: 'SA',
        countryName: 'Saudi Arabia',
        population: 1675368
      },
      {
        id: 'city_004',
        name: 'Medina',
        nameAr: 'المدينة المنورة',
        nameEn: 'Medina',
        latitude: 24.5247,
        longitude: 39.5692,
        countryCode: 'SA',
        countryName: 'Saudi Arabia',
        population: 1180770
      },
      {
        id: 'city_005',
        name: 'Dammam',
        nameAr: 'الدمام',
        nameEn: 'Dammam',
        latitude: 26.4207,
        longitude: 50.0888,
        countryCode: 'SA',
        countryName: 'Saudi Arabia',
        population: 903312
      }
    ],
    'United Arab Emirates': [
      {
        id: 'city_001',
        name: 'Dubai',
        nameAr: 'دبي',
        nameEn: 'Dubai',
        latitude: 25.2048,
        longitude: 55.2708,
        countryCode: 'AE',
        countryName: 'United Arab Emirates',
        population: 2833000
      },
      {
        id: 'city_002',
        name: 'Abu Dhabi',
        nameAr: 'أبوظبي',
        nameEn: 'Abu Dhabi',
        latitude: 24.4539,
        longitude: 54.3773,
        countryCode: 'AE',
        countryName: 'United Arab Emirates',
        population: 1420000
      },
      {
        id: 'city_003',
        name: 'Sharjah',
        nameAr: 'الشارقة',
        nameEn: 'Sharjah',
        latitude: 25.3463,
        longitude: 55.4209,
        countryCode: 'AE',
        countryName: 'United Arab Emirates',
        population: 1274749
      },
      {
        id: 'city_004',
        name: 'Ajman',
        nameAr: 'عجمان',
        nameEn: 'Ajman',
        latitude: 25.4052,
        longitude: 55.4815,
        countryCode: 'AE',
        countryName: 'United Arab Emirates',
        population: 490035
      }
    ],
    'Qatar': [
      {
        id: 'city_001',
        name: 'Doha',
        nameAr: 'الدوحة',
        nameEn: 'Doha',
        latitude: 25.2854,
        longitude: 51.5310,
        countryCode: 'QA',
        countryName: 'Qatar',
        population: 2382000
      }
    ],
    'Bahrain': [
      {
        id: 'city_001',
        name: 'Manama',
        nameAr: 'المنامة',
        nameEn: 'Manama',
        latitude: 26.2285,
        longitude: 50.5860,
        countryCode: 'BH',
        countryName: 'Bahrain',
        population: 330000
      }
    ],
    'Oman': [
      {
        id: 'city_001',
        name: 'Muscat',
        nameAr: 'مسقط',
        nameEn: 'Muscat',
        latitude: 23.5859,
        longitude: 58.4059,
        countryCode: 'OM',
        countryName: 'Oman',
        population: 1560000
      }
    ]
  };

  return fallbackData[countryName] || [];
};

/**
 * التحقق من صلاحية اسم الدولة
 * @param {string} countryName - اسم الدولة
 * @returns {boolean} صالح أم لا
 */
const isValidCountry = (countryName) => {
  const validCountries = [
    'Saudi Arabia',
    'United Arab Emirates', 
    'Qatar',
    'Bahrain',
    'Oman'
  ];
  
  return validCountries.includes(countryName);
};

/**
 * الحصول على أسماء الدول الصالحة
 * @returns {Array} قائمة أسماء الدول
 */
const getValidCountryNames = () => {
  return [
    'Saudi Arabia',
    'United Arab Emirates',
    'Qatar', 
    'Bahrain',
    'Oman'
  ];
};

/**
 * تحديث إعدادات الـ Configuration
 * @param {Object} newConfig - الإعدادات الجديدة
 */
const updateConfig = (newConfig) => {
  Object.assign(GEOGRAPHY_CONFIG, newConfig);
  console.log('⚙️ تم تحديث الإعدادات:', GEOGRAPHY_CONFIG);
};

// Export functions for use
// في حالة استخدام ES6 modules:
// export { getCountries, getCities, detectUserCountry, detectUserCountryAndCities, clearGeographyCache, clearLocalCache, isValidCountry, getValidCountryNames, updateConfig };

// في حالة استخدام Node.js أو CommonJS:
if (typeof module !== 'undefined' && module.exports) {
  module.exports = {
    getCountries,
    getCities,
    detectUserCountry,
    detectUserCountryAndCities,
    clearGeographyCache,
    clearLocalCache,
    isValidCountry,
    getValidCountryNames,
    updateConfig,
    processCitiesResponse,
    getFallbackCountries,
    getFallbackCities
  };
}

// في حالة استخدام في المتصفح مباشرة:
if (typeof window !== 'undefined') {
  window.GeographyAPI = {
    getCountries,
    getCities,
    detectUserCountry,
    detectUserCountryAndCities,
    clearGeographyCache,
    clearLocalCache,
    isValidCountry,
    getValidCountryNames,
    updateConfig,
    processCitiesResponse,
    getFallbackCountries,
    getFallbackCities
  };
} 