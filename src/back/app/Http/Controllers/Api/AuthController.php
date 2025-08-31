<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\LoginLog;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rules\Password;
use Jenssegers\Agent\Agent;

class AuthController extends Controller
{
    protected $whatsappService;

    public function __construct(WhatsAppService $whatsappService)
    {
        $this->whatsappService = $whatsappService;
    }

    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required',
            'two_factor_code' => 'sometimes|string|size:6'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $admin = Admin::where('email', $request->email)->first();

        if (!$admin || !Hash::check($request->password, $admin->password)) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        if ($admin->status !== 'active') {
            return response()->json(['message' => 'Account is inactive'], 403);
        }

        // Check if two factor is enabled
        if ($admin->hasTwoFactorEnabled()) {
            // If two factor code is provided, verify it
            if ($request->has('two_factor_code')) {
                if (!$admin->verifyTwoFactorCode($request->two_factor_code)) {
                    return response()->json(['message' => 'Invalid or expired two factor code'], 401);
                }
                // Code is valid, proceed with login below with roles
            } else {
                // No code provided, send it and ask for it
                $code = $admin->generateTwoFactorCode();
                
                // Send code via WhatsApp
                $phoneNumber = $admin->phone;
                if ($phoneNumber) {
                    $this->whatsappService->sendTwoFactorCode($phoneNumber, $code);
                }

                return response()->json([
                    'message' => 'Two factor authentication code sent to your phone',
                    'requires_2fa' => true,
                    'phone_hint' => $phoneNumber ? '*******' . substr($phoneNumber, -4) : null,
                    'note' => 'Please use the same login endpoint with your email, password, and the 6-digit code you received'
                ], 200);
            }
        }

        // Create token (for both non-2FA users and 2FA users with valid code)
        $token = $admin->createToken('auth_token')->plainTextToken;

        // Log the login
        LoginLog::create([
            'admin_id' => $admin->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'login_at' => now(),
        ]);

        // Load roles and permissions for complete login
        $admin->load(['roles.permissions']);

        return response()->json([
            'message' => 'Login successful',
            'token' => $token,
            'admin' => [
                'id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
                'phone' => $admin->phone,
                'country' => $admin->country,
                'status' => $admin->status,
                'two_factor_enabled' => $admin->two_factor_enabled,
                'roles' => $admin->roles->map(function($role) {
                    return [
                        'id' => $role->id,
                        'name' => $role->name,
                        'page' => $role->page,
                        'permissions' => $role->permissions->map(function($permission) {
                            return [
                                'id' => $permission->id,
                                'name' => $permission->name
                            ];
                        })
                    ];
                })
            ]
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        
        return response()->json([
            'status' => 'success',
            'message' => 'Logged out successfully'
        ]);
    }

    public function me(Request $request)
    {
        $admin = $request->user();
        $admin->load(['roles.permissions']);

        return response()->json([
            'status' => 'success',
            'data' => [
                'admin' => [
                    'id' => $admin->id,
                    'name' => $admin->name,
                    'email' => $admin->email,
                    'phone' => $admin->phone,
                    'country' => $admin->country,
                    'status' => $admin->status,
                    'roles' => $admin->roles->map(function($role) {
                        return [
                            'id' => $role->id,
                            'name' => $role->name,
                            'page' => $role->page,
                            'permissions' => $role->permissions->map(function($permission) {
                                return [
                                    'id' => $permission->id,
                                    'name' => $permission->name
                                ];
                            })
                        ];
                    })
                ]
            ]
        ]);
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'new_password' => ['required', 'confirmed', Password::min(8)
                ->mixedCase()
                ->numbers()
                ->symbols()
            ],
        ]);

        $admin = $request->user();

        if (!Hash::check($request->current_password, $admin->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['كلمة المرور الحالية غير صحيحة'],
            ]);
        }

        $admin->update([
            'password' => Hash::make($request->new_password)
        ]);

        // إلغاء جميع التوكنز القديمة للأمان
        $admin->tokens()->delete();

        // إنشاء توكن جديد
        $token = $admin->createToken('auth-token')->plainTextToken;

        return response()->json([
            'status' => 'success',
            'message' => 'تم تغيير كلمة المرور بنجاح',
            'data' => [
                'token' => $token
            ]
        ]);
    }

    /**
     * Enable two factor authentication
     */
    public function enableTwoFactor(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'phone' => 'required|string|max:20'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $admin = $request->user();
        
        $admin->update([
            'phone' => $request->phone,
            'two_factor_enabled' => true
        ]);

        return response()->json([
            'message' => 'Two factor authentication enabled successfully',
            'admin' => $admin
        ]);
    }

    /**
     * Disable two factor authentication
     */
    public function disableTwoFactor(Request $request)
    {
        $admin = $request->user();
        
        $admin->update([
            'two_factor_enabled' => false,
            'two_factor_code' => null,
            'two_factor_expires_at' => null
        ]);

        return response()->json([
            'message' => 'Two factor authentication disabled successfully',
            'admin' => $admin
        ]);
    }

    /**
     * Send two factor code
     */
    public function sendTwoFactorCode(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $admin = Admin::where('email', $request->email)->first();

        if (!$admin) {
            return response()->json(['message' => 'Admin not found'], 404);
        }

        if (!$admin->hasTwoFactorEnabled()) {
            return response()->json(['message' => 'Two factor authentication is not enabled'], 400);
        }

        $code = $admin->generateTwoFactorCode();
        
        // Send code via WhatsApp
        if ($admin->phone) {
            $sent = $this->whatsappService->sendTwoFactorCode($admin->phone, $code);
            
            if ($sent) {
                return response()->json([
                    'message' => 'Two factor code sent successfully',
                    'phone_hint' => substr($admin->phone, -4)
                ]);
            } else {
                return response()->json(['message' => 'Failed to send two factor code'], 500);
            }
        }

        return response()->json(['message' => 'Phone number not found'], 400);
    }

    /**
     * Verify two factor code and login
     */
    public function verifyTwoFactorCode(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'otp' => 'required|string|size:6'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'خطأ في البيانات المدخلة',
                'errors' => $validator->errors()
            ], 422);
        }

        $admin = Admin::where('email', $request->email)->first();

        if (!$admin) {
            return response()->json([
                'status' => 'error',
                'message' => 'المستخدم غير موجود'
            ], 404);
        }

        if (!$admin->hasTwoFactorEnabled()) {
            return response()->json([
                'status' => 'error',
                'message' => 'المصادقة الثنائية غير مفعلة لهذا المستخدم'
            ], 400);
        }

        // التحقق من الـ OTP (كود عشوائي مكون من 6 أرقام)
        if (!$admin->verifyTwoFactorCode($request->otp)) {
            return response()->json([
                'status' => 'error',
                'message' => 'كود التحقق غير صحيح'
            ], 401);
        }

        // إذا كان الكود صحيح، عمل login
        $token = $admin->createToken('auth-token')->plainTextToken;
        
        // مسح الكود المؤقت بعد الاستخدام
        $admin->update([
            'two_factor_code' => null,
            'two_factor_expires_at' => null
        ]);

        // Load roles and permissions for complete login
        $admin->load(['roles.permissions']);

        return response()->json([
            'status' => 'success',
            'message' => 'تم تسجيل الدخول بنجاح',
            'data' => [
                'token' => $token,
                'admin' => [
                    'id' => $admin->id,
                    'name' => $admin->name,
                    'email' => $admin->email,
                    'phone' => $admin->phone,
                    'country' => $admin->country,
                    'status' => $admin->status,
                    'two_factor_enabled' => $admin->two_factor_enabled,
                    'roles' => $admin->roles->map(function($role) {
                        return [
                            'id' => $role->id,
                            'name' => $role->name,
                            'page' => $role->page,
                            'permissions' => $role->permissions->map(function($permission) {
                                return [
                                    'id' => $permission->id,
                                    'name' => $permission->name
                                ];
                            })
                        ];
                    })
                ]
            ]
        ]);
    }

    /**
     * Admin forgot password
     */
    public function forgotPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'خطأ في البيانات المدخلة',
                'errors' => $validator->errors()
            ], 422);
        }

        $admin = Admin::where('email', $request->email)->first();

        if (!$admin) {
            return response()->json([
                'status' => 'error',
                'message' => 'البريد الإلكتروني غير موجود'
            ], 404);
        }

        // توليد كود استعادة كلمة المرور (6 أرقام عشوائية)
        $resetCode = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        
        $admin->update([
            'two_factor_code' => $resetCode,
            'two_factor_expires_at' => now()->addMinutes(10) // صالح لمدة 10 دقائق
        ]);

        // إرسال الكود عبر الواتساب إذا كان رقم الهاتف متوفر
        if ($admin->phone) {
            $message = "كود استعادة كلمة المرور: {$resetCode}";
            $this->whatsappService->sendTwoFactorCode($admin->phone, $resetCode);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'تم إرسال كود استعادة كلمة المرور',
            'data' => [
                'phone_hint' => $admin->phone ? '*******' . substr($admin->phone, -4) : null,
                'expires_in' => '10 دقائق'
            ]
        ]);
    }

    /**
     * Admin reset password
     */
    public function resetPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'reset_code' => 'required|string|size:6',
            'password' => ['required', 'confirmed', Password::min(8)
                ->mixedCase()
                ->numbers()
                ->symbols()
            ]
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'خطأ في البيانات المدخلة',
                'errors' => $validator->errors()
            ], 422);
        }

        $admin = Admin::where('email', $request->email)->first();

        if (!$admin) {
            return response()->json([
                'status' => 'error',
                'message' => 'البريد الإلكتروني غير موجود'
            ], 404);
        }

        // التحقق من كود الاستعادة
        if ($admin->two_factor_code !== $request->reset_code || $admin->two_factor_expires_at < now()) {
            return response()->json([
                'status' => 'error',
                'message' => 'كود الاستعادة غير صحيح أو منتهي الصلاحية'
            ], 401);
        }

        // تحديث كلمة المرور ومسح كود الاستعادة
        $admin->update([
            'password' => Hash::make($request->password),
            'two_factor_code' => null,
            'two_factor_expires_at' => null
        ]);

        // إلغاء جميع التوكنز السابقة للأمان
        $admin->tokens()->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'تم تغيير كلمة المرور بنجاح'
        ]);
    }

    /**
     * Enable two factor authentication for any admin (by another admin)
     */
    public function enableTwoFactorForAdmin(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'admin_id' => 'required|exists:admins,id',
            'phone' => 'required|string|max:20'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'خطأ في البيانات المدخلة',
                'errors' => $validator->errors()
            ], 422);
        }

        $targetAdmin = Admin::find($request->admin_id);

        if (!$targetAdmin) {
            return response()->json([
                'status' => 'error',
                'message' => 'المدير المحدد غير موجود'
            ], 404);
        }

        $targetAdmin->update([
            'phone' => $request->phone,
            'two_factor_enabled' => true
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'تم تفعيل المصادقة الثنائية للمدير بنجاح',
            'data' => [
                'admin' => [
                    'id' => $targetAdmin->id,
                    'name' => $targetAdmin->name,
                    'email' => $targetAdmin->email,
                    'phone' => $targetAdmin->phone,
                    'two_factor_enabled' => $targetAdmin->two_factor_enabled
                ]
            ]
        ]);
    }

    /**
     * Disable two factor authentication for any admin (by another admin)
     */
    public function disableTwoFactorForAdmin(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'admin_id' => 'required|exists:admins,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'خطأ في البيانات المدخلة',
                'errors' => $validator->errors()
            ], 422);
        }

        $targetAdmin = Admin::find($request->admin_id);

        if (!$targetAdmin) {
            return response()->json([
                'status' => 'error',
                'message' => 'المدير المحدد غير موجود'
            ], 404);
        }

        $targetAdmin->update([
            'two_factor_enabled' => false,
            'two_factor_code' => null,
            'two_factor_expires_at' => null
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'تم إلغاء تفعيل المصادقة الثنائية للمدير بنجاح',
            'data' => [
                'admin' => [
                    'id' => $targetAdmin->id,
                    'name' => $targetAdmin->name,
                    'email' => $targetAdmin->email,
                    'phone' => $targetAdmin->phone,
                    'two_factor_enabled' => $targetAdmin->two_factor_enabled
                ]
            ]
        ]);
    }
}
