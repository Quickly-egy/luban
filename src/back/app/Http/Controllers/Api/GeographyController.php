<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeographyController extends Controller
{
    private string $baseUrl;
    private string $apiToken;

    public function __construct()
    {
        $this->baseUrl = env('GEOGRAPHY_API_BASE', 'https://apix.asyadexpress.com/v2');
        $this->apiToken = env('GEOGRAPHY_API_TOKEN', '');
    }

    /**
     * جلب جميع الدول المدعومة
     * GET /api/countries
     */
    public function getCountries()
    {
        try {
            // محاولة جلب البيانات من الـ Cache أولاً (24 ساعة)
            $countries = Cache::remember('geography_countries', 24 * 3600, function () {
                return $this->fetchCountriesFromAPI();
            });

            return response()->json([
                'success' => true,
                'message' => 'تم جلب الدول بنجاح',
                'data' => [
                    'countryList' => $countries
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Geography API Error - Countries: ' . $e->getMessage());
            
            // إرجاع البيانات الاحتياطية في حالة الفشل
            return response()->json([
                'success' => true,
                'message' => 'تم جلب البيانات من المصدر الاحتياطي',
                'data' => [
                    'countryList' => $this->getFallbackCountries()
                ],
                'fallback' => true
            ]);
        }
    }

    /**
     * جلب مدن/مناطق دولة معينة
     * GET /api/countries/{countryName}/cities
     */
    public function getCities(string $countryName)
    {
        try {
            // فك ترميز اسم الدولة
            $countryName = urldecode($countryName);
            
            // محاولة جلب البيانات من الـ Cache أولاً (24 ساعة)
            $cacheKey = 'geography_cities_' . str_replace(' ', '_', strtolower($countryName));
            $cities = Cache::remember($cacheKey, 24 * 3600, function () use ($countryName) {
                return $this->fetchCitiesFromAPI($countryName);
            });

            return response()->json([
                'success' => true,
                'message' => 'تم جلب المدن بنجاح',
                'data' => $cities
            ]);

        } catch (\Exception $e) {
            Log::error('Geography API Error - Cities for ' . $countryName . ': ' . $e->getMessage());
            
            // إرجاع البيانات الاحتياطية في حالة الفشل
            return response()->json([
                'success' => true,
                'message' => 'تم جلب البيانات من المصدر الاحتياطي',
                'data' => $this->getFallbackCities($countryName),
                'fallback' => true
            ]);
        }
    }

    /**
     * جلب الدول من API الخارجي
     */
    private function fetchCountriesFromAPI(): array
    {
        $response = Http::timeout(10)
            ->withHeaders([
                'Authorization' => 'Bearer ' . $this->apiToken,
                'Content-Type' => 'application/json',
            ])
            ->get($this->baseUrl . '/countries');

        if (!$response->successful()) {
            throw new \Exception('Failed to fetch countries from external API: ' . $response->status());
        }

        $data = $response->json();
        
        if (!isset($data['success']) || !$data['success'] || !isset($data['data']['countryList'])) {
            throw new \Exception('Invalid response format from external API');
        }

        // فلترة الدول المطلوبة فقط (دول الخليج)
        $allowedCountries = [
            'Bahrain', 'Saudi Arabia', 'Qatar', 
            'United Arab Emirates', 'Oman'
        ];

        return array_filter($data['data']['countryList'], function ($country) use ($allowedCountries) {
            return in_array($country['countryName'] ?? '', $allowedCountries);
        });
    }

    /**
     * جلب المدن من API الخارجي
     */
    private function fetchCitiesFromAPI(string $countryName): array
    {
        $encodedCountryName = urlencode($countryName);
        
        $response = Http::timeout(10)
            ->withHeaders([
                'Authorization' => 'Bearer ' . $this->apiToken,
                'Content-Type' => 'application/json',
            ])
            ->get($this->baseUrl . '/countries/' . $encodedCountryName . '/cities');

        if (!$response->successful()) {
            throw new \Exception('Failed to fetch cities from external API: ' . $response->status());
        }

        $data = $response->json();
        
        if (!isset($data['success']) || !$data['success'] || !isset($data['data'])) {
            throw new \Exception('Invalid response format from external API');
        }

        return $data['data'];
    }

    /**
     * البيانات الاحتياطية للدول
     */
    private function getFallbackCountries(): array
    {
        return [
            [
                'countryName' => 'Saudi Arabia',
                'countryCode' => 'SA',
                'countryCallCode' => '966',
                'countryCurrency' => 'SAR'
            ],
            [
                'countryName' => 'United Arab Emirates',
                'countryCode' => 'AE',
                'countryCallCode' => '971',
                'countryCurrency' => 'AED'
            ],
            [
                'countryName' => 'Qatar',
                'countryCode' => 'QA',
                'countryCallCode' => '974',
                'countryCurrency' => 'QAR'
            ],
            [
                'countryName' => 'Bahrain',
                'countryCode' => 'BH',
                'countryCallCode' => '973',
                'countryCurrency' => 'BHD'
            ],
            [
                'countryName' => 'Oman',
                'countryCode' => 'OM',
                'countryCallCode' => '968',
                'countryCurrency' => 'OMR'
            ]
        ];
    }

    /**
     * البيانات الاحتياطية للمدن
     */
    private function getFallbackCities(string $countryName): array
    {
        $fallbackData = [
            'Saudi Arabia' => [
                'city_001' => [
                    'name' => 'Riyadh',
                    'name_ar' => 'الرياض',
                    'name_en' => 'Riyadh',
                    'latitude' => '24.7136',
                    'longitude' => '46.6753',
                    'cca2' => 'SA',
                    'adm0name' => 'Saudi Arabia',
                    'pop_max' => 6506700
                ],
                'city_002' => [
                    'name' => 'Jeddah',
                    'name_ar' => 'جدة',
                    'name_en' => 'Jeddah',
                    'latitude' => '21.4858',
                    'longitude' => '39.1925',
                    'cca2' => 'SA',
                    'adm0name' => 'Saudi Arabia',
                    'pop_max' => 3430697
                ],
                'city_003' => [
                    'name' => 'Mecca',
                    'name_ar' => 'مكة المكرمة',
                    'name_en' => 'Mecca',
                    'latitude' => '21.3891',
                    'longitude' => '39.8579',
                    'cca2' => 'SA',
                    'adm0name' => 'Saudi Arabia',
                    'pop_max' => 1675368
                ],
                'city_004' => [
                    'name' => 'Medina',
                    'name_ar' => 'المدينة المنورة',
                    'name_en' => 'Medina',
                    'latitude' => '24.5247',
                    'longitude' => '39.5692',
                    'cca2' => 'SA',
                    'adm0name' => 'Saudi Arabia',
                    'pop_max' => 1180770
                ],
                'city_005' => [
                    'name' => 'Dammam',
                    'name_ar' => 'الدمام',
                    'name_en' => 'Dammam',
                    'latitude' => '26.4207',
                    'longitude' => '50.0888',
                    'cca2' => 'SA',
                    'adm0name' => 'Saudi Arabia',
                    'pop_max' => 903312
                ]
            ],
            'United Arab Emirates' => [
                'city_001' => [
                    'name' => 'Dubai',
                    'name_ar' => 'دبي',
                    'name_en' => 'Dubai',
                    'latitude' => '25.2048',
                    'longitude' => '55.2708',
                    'cca2' => 'AE',
                    'adm0name' => 'United Arab Emirates',
                    'pop_max' => 2833000
                ],
                'city_002' => [
                    'name' => 'Abu Dhabi',
                    'name_ar' => 'أبوظبي',
                    'name_en' => 'Abu Dhabi',
                    'latitude' => '24.4539',
                    'longitude' => '54.3773',
                    'cca2' => 'AE',
                    'adm0name' => 'United Arab Emirates',
                    'pop_max' => 1420000
                ],
                'city_003' => [
                    'name' => 'Sharjah',
                    'name_ar' => 'الشارقة',
                    'name_en' => 'Sharjah',
                    'latitude' => '25.3463',
                    'longitude' => '55.4209',
                    'cca2' => 'AE',
                    'adm0name' => 'United Arab Emirates',
                    'pop_max' => 1274749
                ],
                'city_004' => [
                    'name' => 'Ajman',
                    'name_ar' => 'عجمان',
                    'name_en' => 'Ajman',
                    'latitude' => '25.4052',
                    'longitude' => '55.4815',
                    'cca2' => 'AE',
                    'adm0name' => 'United Arab Emirates',
                    'pop_max' => 490035
                ]
            ],
            'Qatar' => [
                'city_001' => [
                    'name' => 'Doha',
                    'name_ar' => 'الدوحة',
                    'name_en' => 'Doha',
                    'latitude' => '25.2854',
                    'longitude' => '51.5310',
                    'cca2' => 'QA',
                    'adm0name' => 'Qatar',
                    'pop_max' => 2382000
                ]
            ],
            'Bahrain' => [
                'city_001' => [
                    'name' => 'Manama',
                    'name_ar' => 'المنامة',
                    'name_en' => 'Manama',
                    'latitude' => '26.2285',
                    'longitude' => '50.5860',
                    'cca2' => 'BH',
                    'adm0name' => 'Bahrain',
                    'pop_max' => 330000
                ]
            ],
            'Oman' => [
                'city_001' => [
                    'name' => 'Muscat',
                    'name_ar' => 'مسقط',
                    'name_en' => 'Muscat',
                    'latitude' => '23.5859',
                    'longitude' => '58.4059',
                    'cca2' => 'OM',
                    'adm0name' => 'Oman',
                    'pop_max' => 1560000
                ]
            ]
        ];

        return $fallbackData[$countryName] ?? [];
    }

    /**
     * تحديد دولة المستخدم بناءً على IP
     * GET /api/detect-user-country
     */
    public function detectUserCountry(Request $request)
    {
        try {
            // الحصول على IP address الخاص بالمستخدم
            $userIP = $this->getUserIP($request);
            
            // التحقق من الـ Cache أولاً
            $cacheKey = 'user_country_' . md5($userIP);
            $locationData = Cache::remember($cacheKey, 3600, function () use ($userIP) {
                return $this->detectLocationByIP($userIP);
            });

            // التحقق من أن الدولة مدعومة
            $supportedCountries = $this->getSupportedCountries();
            $detectedCountry = $locationData['country'] ?? null;
            
            if ($detectedCountry && in_array($detectedCountry, $supportedCountries)) {
                return response()->json([
                    'success' => true,
                    'message' => 'تم تحديد دولة المستخدم بنجاح',
                    'data' => [
                        'userIP' => $userIP,
                        'detectedCountry' => $detectedCountry,
                        'countryCode' => $locationData['countryCode'] ?? null,
                        'city' => $locationData['city'] ?? null,
                        'region' => $locationData['region'] ?? null,
                        'timezone' => $locationData['timezone'] ?? null,
                        'isSupported' => true,
                        'source' => $locationData['source'] ?? 'ip-api'
                    ]
                ]);
            } else {
                return response()->json([
                    'success' => true,
                    'message' => 'تم تحديد الموقع ولكن الدولة غير مدعومة',
                    'data' => [
                        'userIP' => $userIP,
                        'detectedCountry' => $detectedCountry,
                        'countryCode' => $locationData['countryCode'] ?? null,
                        'city' => $locationData['city'] ?? null,
                        'region' => $locationData['region'] ?? null,
                        'isSupported' => false,
                        'supportedCountries' => $supportedCountries,
                        'source' => $locationData['source'] ?? 'ip-api'
                    ]
                ]);
            }

        } catch (\Exception $e) {
            Log::error('Error detecting user country: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'فشل في تحديد دولة المستخدم',
                'error' => $e->getMessage(),
                'data' => [
                    'userIP' => $this->getUserIP($request),
                    'detectedCountry' => null,
                    'isSupported' => false,
                    'supportedCountries' => $this->getSupportedCountries()
                ]
            ], 500);
        }
    }

    /**
     * الحصول على IP address الخاص بالمستخدم
     */
    private function getUserIP(Request $request): string
    {
        // التحقق من Headers مختلفة للحصول على الـ IP الحقيقي
        $ipKeys = [
            'HTTP_CF_CONNECTING_IP',     // Cloudflare
            'HTTP_CLIENT_IP',            // Proxy
            'HTTP_X_FORWARDED_FOR',      // Load Balancer/Proxy
            'HTTP_X_FORWARDED',          // Proxy
            'HTTP_X_CLUSTER_CLIENT_IP',  // Cluster
            'HTTP_FORWARDED_FOR',        // Proxy
            'HTTP_FORWARDED',            // Proxy
            'REMOTE_ADDR'                // Standard
        ];

        foreach ($ipKeys as $key) {
            if (!empty($_SERVER[$key])) {
                $ips = explode(',', $_SERVER[$key]);
                $ip = trim($ips[0]);
                
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }

        // Fallback to request IP
        $ip = $request->ip();
        
        // إذا كان localhost، استخدم IP عام للاختبار
        if ($ip === '127.0.0.1' || $ip === '::1' || strpos($ip, '192.168.') === 0) {
            return '8.8.8.8'; // Google DNS for testing
        }

        return $ip;
    }

    /**
     * تحديد الموقع بناءً على IP
     */
    private function detectLocationByIP(string $ip): array
    {
        try {
            // استخدام ip-api.com (مجاني)
            $response = Http::timeout(10)
                ->get("http://ip-api.com/json/{$ip}?fields=status,message,country,countryCode,region,city,timezone");

            if ($response->successful()) {
                $data = $response->json();
                
                if ($data['status'] === 'success') {
                    return [
                        'country' => $data['country'] ?? null,
                        'countryCode' => $data['countryCode'] ?? null,
                        'region' => $data['region'] ?? null,
                        'city' => $data['city'] ?? null,
                        'timezone' => $data['timezone'] ?? null,
                        'source' => 'ip-api'
                    ];
                } else {
                    throw new \Exception($data['message'] ?? 'Failed to get location from ip-api');
                }
            }

            // Fallback: استخدام ipinfo.io
            return $this->detectLocationByIPInfo($ip);

        } catch (\Exception $e) {
            Log::warning('ip-api failed: ' . $e->getMessage());
            
            // Fallback: استخدام ipinfo.io
            return $this->detectLocationByIPInfo($ip);
        }
    }

    /**
     * Fallback method using ipinfo.io
     */
    private function detectLocationByIPInfo(string $ip): array
    {
        try {
            $response = Http::timeout(10)
                ->get("https://ipinfo.io/{$ip}/json");

            if ($response->successful()) {
                $data = $response->json();
                
                return [
                    'country' => $this->getCountryNameFromCode($data['country'] ?? ''),
                    'countryCode' => $data['country'] ?? null,
                    'region' => $data['region'] ?? null,
                    'city' => $data['city'] ?? null,
                    'timezone' => $data['timezone'] ?? null,
                    'source' => 'ipinfo'
                ];
            }

            throw new \Exception('Failed to get location from ipinfo.io');

        } catch (\Exception $e) {
            Log::error('All IP detection services failed: ' . $e->getMessage());
            
            // Return empty data if all services fail
            return [
                'country' => null,
                'countryCode' => null,
                'region' => null,
                'city' => null,
                'timezone' => null,
                'source' => 'fallback'
            ];
        }
    }

    /**
     * تحويل كود الدولة إلى اسم كامل
     */
    private function getCountryNameFromCode(string $countryCode): ?string
    {
        $countryCodes = [
            'SA' => 'Saudi Arabia',
            'AE' => 'United Arab Emirates',
            'QA' => 'Qatar',
            'BH' => 'Bahrain',
            'OM' => 'Oman'
        ];

        return $countryCodes[$countryCode] ?? null;
    }

    /**
     * الحصول على قائمة الدول المدعومة
     */
    private function getSupportedCountries(): array
    {
        return ['Saudi Arabia', 'United Arab Emirates', 'Qatar', 'Bahrain', 'Oman'];
    }

    /**
     * مسح الـ Cache
     * DELETE /api/geography/cache
     */
    public function clearCache()
    {
        try {
            // مسح كل cache الجغرافيا
            Cache::forget('geography_countries');
            
            // مسح cache المدن لكل الدول
            $countries = ['Saudi Arabia', 'United Arab Emirates', 'Qatar', 'Bahrain', 'Oman'];
            foreach ($countries as $country) {
                $cacheKey = 'geography_cities_' . str_replace(' ', '_', strtolower($country));
                Cache::forget($cacheKey);
            }

            // مسح cache تحديد دولة المستخدم
            $this->clearUserCountryCache();

            return response()->json([
                'success' => true,
                'message' => 'تم مسح الذاكرة المؤقتة بنجاح'
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to clear geography cache: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'فشل في مسح الذاكرة المؤقتة',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * مسح cache تحديد دولة المستخدم
     */
    private function clearUserCountryCache()
    {
        // نظرًا لأن cache keys تحتوي على hash للـ IP، نحتاج لمسح كل cache patterns
        // هذا يتطلب تتبع أفضل، لكن للآن سنتركه كما هو
        // يمكن تحسينه لاحقاً بتخزين list of cache keys
    }
} 