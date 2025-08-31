<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ClientController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $clients = Client::with('addresses')
            ->orderBy('created_at', 'desc')
            ->get();
            
        return response()->json([
            'success' => true,
            'message' => 'تم استرجاع قائمة العملاء بنجاح',
            'data' => $clients
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $client = Client::find($id);
        
        if (!$client) {
            return response()->json(['message' => 'Client not found'], 404);
        }

        return response()->json($client);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $client = Client::find($id);
        
        if (!$client) {
            return response()->json(['message' => 'Client not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'first_name' => 'string|max:255',
            'last_name' => 'string|max:255',
            'email' => ['email', 'max:255', Rule::unique('clients')->ignore($client->id)],
            'phone' => 'string|max:20',
            'country' => 'string|max:255',
            'gender' => 'in:male,female',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $client->update($request->all());

        return response()->json([
            'message' => 'Client updated successfully',
            'client' => $client
        ]);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $client = Client::find($id);
        
        if (!$client) {
            return response()->json(['message' => 'Client not found'], 404);
        }

        $client->delete();

        return response()->json([
            'message' => 'Client deleted successfully'
        ]);
    }

    // Register a new client without OTP
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:clients',
            'phone' => 'required|string|max:20',
            'country' => 'required|string|max:255',
            // Password is no longer required from user
            'gender' => 'required|in:male,female',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Generate a random password
        $randomPassword = str_pad(random_int(0, 99999999), 8, '0', STR_PAD_LEFT);

        $client = Client::create([
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'email' => $request->email,
            'phone' => $request->phone,
            'country' => $request->country,
            'password' => Hash::make($randomPassword),
            'gender' => $request->gender,
            // Account is activated immediately
            'email_verified' => true,
            'is_active' => true
        ]);

        // Create auth token for immediate login
        $token = $client->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'تم التسجيل وتفعيل الحساب بنجاح!',
            'client' => $client,
            'token' => $token,
            'generated_password' => $randomPassword,
            'note' => 'تم تفعيل الحساب تلقائياً ويمكنك تسجيل الدخول باستخدام كلمة المرور المولدة'
        ], 201);
    }

    // Login client
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $client = Client::where('email', $request->email)->first();

        if (!$client || !Hash::check($request->password, $client->password)) {
            return response()->json([
                'message' => 'بيانات الدخول غير صحيحة'
            ], 401);
        }

        if (!$client->is_active) {
            return response()->json([
                'message' => 'حسابك غير نشط، يرجى التواصل مع الإدارة'
            ], 403);
        }

        if (!$client->email_verified) {
            return response()->json([
                'message' => 'يجب تأكيد الحساب أولاً',
                'client_id' => $client->id,
                'phone' => $client->phone,
                'note' => 'استخدم API verify-registration لتأكيد الحساب'
            ], 403);
        }

        // Check if client has 2FA enabled
        if ($client->two_factor_enabled) {
            return response()->json([
                'message' => 'المصادقة الثنائية مفعلة. استخدم API login-with-2fa',
                'requires_2fa' => true
            ], 200);
        }

        $token = $client->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'تم تسجيل الدخول بنجاح',
            'client' => $client,
            'token' => $token
        ]);
    }

    // Toggle client active status
    public function toggleStatus($id)
    {
        $client = Client::find($id);
        
        if (!$client) {
            return response()->json(['message' => 'Client not found'], 404);
        }

        $client->is_active = !$client->is_active;
        $client->save();

        return response()->json([
            'message' => 'Client status updated successfully',
            'is_active' => $client->is_active
        ]);
    }

    // Forgot password - returns OTP in response
    public function forgotPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|exists:clients,email',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $client = Client::where('email', $request->email)->first();
        
        if (!$client->email_verified) {
            return response()->json([
                'message' => 'يجب تأكيد الحساب أولاً قبل استعادة كلمة المرور',
                'client_id' => $client->id
            ], 400);
        }
        
        // توليد كود إعادة تعيين كلمة المرور مباشرة
        $resetCode = $client->generatePasswordResetCode();
        
        return response()->json([
            'message' => 'تم توليد كود إعادة تعيين كلمة المرور',
            'phone' => $client->phone,
            'otp' => $resetCode,
            'expires_at' => $client->password_reset_expires_at->format('Y-m-d H:i:s'),
            'note' => 'استخدم هذا الكود مع API reset-password خلال 10 دقائق'
        ]);
    }

    // Reset password with WhatsApp code
    public function resetPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|exists:clients,email',
            'reset_code' => 'required|string|size:6',
            'new_password' => 'required|string|min:6',
            'new_password_confirmation' => 'required|string|same:new_password',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $client = Client::where('email', $request->email)->first();

        if ($client->resetPasswordWithCode($request->reset_code, $request->new_password)) {
            return response()->json([
                'message' => 'تم إعادة تعيين كلمة المرور بنجاح'
            ]);
        } else {
            return response()->json([
                'message' => 'كود إعادة التعيين غير صحيح أو منتهي الصلاحية'
            ], 400);
        }
    }

    // Get authenticated client profile
    public function getProfile(Request $request)
    {
        return response()->json([
            'message' => 'Profile retrieved successfully',
            'client' => $request->user()
        ]);
    }

    // Update authenticated client profile
    public function updateProfile(Request $request)
    {
        $client = $request->user();
        
        $validator = Validator::make($request->all(), [
            'first_name' => 'sometimes|required|string|max:255',
            'last_name' => 'sometimes|required|string|max:255',
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('clients')->ignore($client->id)],
            'country' => 'sometimes|required|string|max:255',
            'gender' => 'sometimes|required|in:male,female',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'فشل في التحقق من البيانات',
                'errors' => $validator->errors()
            ], 422);
        }

        // التحقق من أن الإيميل الجديد غير مستخدم
        if ($request->has('email') && $request->email !== $client->email) {
            $emailExists = Client::where('email', $request->email)->exists();
            if ($emailExists) {
                return response()->json([
                    'success' => false,
                    'message' => 'هذا الإيميل مستخدم بالفعل'
                ], 422);
            }
        }

        // تحديث البيانات المسموحة فقط (بدون رقم الهاتف)
        $allowedFields = ['first_name', 'last_name', 'email', 'country', 'gender'];
        $updateData = $request->only($allowedFields);
        
        $client->update($updateData);

        return response()->json([
            'success' => true,
            'message' => 'تم تحديث الملف الشخصي بنجاح',
            'client' => [
                'id' => $client->id,
                'first_name' => $client->first_name,
                'last_name' => $client->last_name,
                'email' => $client->email,
                'phone' => $client->phone,
                'country' => $client->country,
                'gender' => $client->gender,
                'is_active' => $client->is_active,
                'email_verified' => $client->email_verified,
                'two_factor_enabled' => $client->two_factor_enabled,
                'updated_at' => $client->updated_at,
            ]
        ]);
    }

    /**
     * تغيير كلمة المرور للعميل المُصادق عليه
     */
    public function changePassword(Request $request)
    {
        $client = $request->user();
        
        $validator = Validator::make($request->all(), [
            'new_password' => 'required|string|min:6',
            'new_password_confirmation' => 'required|string|same:new_password',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'فشل في التحقق من البيانات',
                'errors' => $validator->errors()
            ], 422);
        }

        // تحديث كلمة المرور
        $client->password = Hash::make($request->new_password);
        $client->save();

        return response()->json([
            'success' => true,
            'message' => 'تم تغيير كلمة المرور بنجاح',
            'phone' => $client->phone,
            'client_info' => [
                'id' => $client->id,
                'first_name' => $client->first_name,
                'last_name' => $client->last_name,
                'email' => $client->email,
                'updated_at' => $client->updated_at->format('Y-m-d H:i:s')
            ]
        ]);
    }

    /**
     * بدء عملية تغيير رقم الهاتف - إرسال OTP للرقم الجديد
     */
    public function requestPhoneChange(Request $request)
    {
        $client = $request->user();
        
        $validator = Validator::make($request->all(), [
            'new_phone' => 'required|string|max:20',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'فشل في التحقق من البيانات',
                'errors' => $validator->errors()
            ], 422);
        }

        // التحقق من أن الرقم الجديد غير مستخدم
        $phoneExists = Client::where('phone', $request->new_phone)
                           ->where('id', '!=', $client->id)
                           ->exists();
        
        if ($phoneExists) {
            return response()->json([
                'success' => false,
                'message' => 'رقم الهاتف هذا مستخدم بالفعل'
            ], 422);
        }

        // إنشاء OTP مؤقت لتغيير الهاتف
        $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $client->otp = $otp;
        $client->otp_expires_at = now()->addMinutes(10);
        $client->save();

        // حفظ الرقم الجديد في cache لمدة 15 دقيقة
        \Cache::put('phone_change_request_' . $client->id, $request->new_phone, now()->addMinutes(15));

        // إرجاع OTP في الاستجابة بدلاً من إرساله عبر الواتساب
        return response()->json([
            'success' => true,
            'message' => 'تم توليد كود التحقق لتغيير رقم الهاتف',
            'new_phone' => $request->new_phone,
            'otp' => $otp,
            'expires_at' => $client->otp_expires_at->format('Y-m-d H:i:s'),
            'note' => 'استخدم هذا الكود مع API confirm-phone-change خلال 10 دقائق'
        ]);
    }

    /**
     * تأكيد تغيير رقم الهاتف بـ OTP
     */
    public function confirmPhoneChange(Request $request)
    {
        $client = $request->user();
        
        $validator = Validator::make($request->all(), [
            'otp' => 'required|string|size:6',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'فشل في التحقق من البيانات',
                'errors' => $validator->errors()
            ], 422);
        }

        // التحقق من OTP
        if ($client->otp !== $request->otp || 
            !$client->otp_expires_at || 
            $client->otp_expires_at->isPast()) {
            
            return response()->json([
                'success' => false,
                'message' => 'كود التحقق غير صحيح أو منتهي الصلاحية'
            ], 422);
        }

        // الحصول على الرقم الجديد من cache
        $newPhone = \Cache::get('phone_change_request_' . $client->id);
        
        if (!$newPhone) {
            return response()->json([
                'success' => false,
                'message' => 'لم يتم العثور على طلب تغيير رقم الهاتف'
            ], 400);
        }

        // التحقق مرة أخرى من أن الرقم غير مستخدم
        $phoneExists = Client::where('phone', $newPhone)
                           ->where('id', '!=', $client->id)
                           ->exists();
        
        if ($phoneExists) {
            return response()->json([
                'success' => false,
                'message' => 'رقم الهاتف هذا مستخدم بالفعل'
            ], 422);
        }

        // تحديث رقم الهاتف
        $oldPhone = $client->phone;
        $client->phone = $newPhone;
        $client->otp = null;
        $client->otp_expires_at = null;
        $client->save();

        // حذف طلب التغيير من cache
        \Cache::forget('phone_change_request_' . $client->id);

        return response()->json([
            'success' => true,
            'message' => 'تم تغيير رقم الهاتف بنجاح',
            'client' => [
                'id' => $client->id,
                'first_name' => $client->first_name,
                'last_name' => $client->last_name,
                'email' => $client->email,
                'phone' => $client->phone,
                'country' => $client->country,
                'gender' => $client->gender,
                'old_phone' => $oldPhone,
                'updated_at' => $client->updated_at,
            ]
        ]);
    }

    // Logout client
    public function logout(Request $request)
    {
        // Revoke the token that was used to authenticate the current request
        $request->user()->currentAccessToken()->delete();
        
        return response()->json([
            'message' => 'Logged out successfully'
        ]);
    }

    // ==================== Two Factor Authentication Methods ====================

    /**
     * Enable Two Factor Authentication for client
     */
    public function enableTwoFactor(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'phone' => 'required|string|max:20',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $client = $request->user();
        $client->phone = $request->phone;
        $client->enableTwoFactor();

        return response()->json([
            'message' => 'تم تفعيل المصادقة الثنائية بنجاح',
            'two_factor_enabled' => true
        ]);
    }

    /**
     * Disable Two Factor Authentication for client
     */
    public function disableTwoFactor(Request $request)
    {
        $client = $request->user();
        $client->disableTwoFactor();

        return response()->json([
            'message' => 'تم إيقاف المصادقة الثنائية بنجاح',
            'two_factor_enabled' => false
        ]);
    }

    /**
     * Login with Two Factor Authentication
     */
    public function loginWithTwoFactor(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required',
            'two_factor_code' => 'sometimes|string|size:6',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $client = Client::where('email', $request->email)->first();

        if (!$client || !Hash::check($request->password, $client->password)) {
            return response()->json([
                'message' => 'بيانات الدخول غير صحيحة'
            ], 401);
        }

        if (!$client->is_active) {
            return response()->json([
                'message' => 'الحساب غير مفعل'
            ], 403);
        }

        // If two factor is enabled
        if ($client->two_factor_enabled) {
            // If no code provided, send code
            if (!$request->has('two_factor_code')) {
                $success = $client->sendTwoFactorCode();
                
                if (!$success) {
                    return response()->json([
                        'message' => 'فشل في إرسال رمز التحقق'
                    ], 500);
                }

                return response()->json([
                    'message' => 'تم إرسال رمز التحقق إلى هاتفك',
                    'requires_2fa' => true
                ]);
            }

            // If code provided, verify it
            if (!$client->verifyTwoFactorCode($request->two_factor_code)) {
                return response()->json([
                    'message' => 'رمز التحقق غير صحيح أو منتهي الصلاحية'
                ], 422);
            }

            $client->clearTwoFactorCode();
        }

        $token = $client->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'تم تسجيل الدخول بنجاح',
            'client' => $client,
            'token' => $token
        ]);
    }

    /**
     * Verify Two Factor Code (Separate Endpoint)
     */
    public function verifyTwoFactorCode(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'otp' => 'required|string|size:6',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $client = Client::where('email', $request->email)->first();

        if (!$client) {
            return response()->json([
                'message' => 'العميل غير موجود'
            ], 404);
        }

        if (!$client->verifyTwoFactorCode($request->otp)) {
            return response()->json([
                'message' => 'رمز التحقق غير صحيح أو منتهي الصلاحية'
            ], 422);
        }

        $client->clearTwoFactorCode();
        $token = $client->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'تم التحقق بنجاح',
            'client' => $client,
            'token' => $token
        ]);
    }

    /**
     * Forgot Password with WhatsApp
     */
    public function forgotPasswordWhatsApp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|exists:clients,email',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $client = Client::where('email', $request->email)->first();
        
        if (!$client->phone) {
            return response()->json([
                'message' => 'رقم الهاتف غير مسجل للعميل'
            ], 422);
        }

        // Generate random 6-digit reset code
        $resetCode = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $client->otp = $resetCode;
        $client->otp_expires_at = now()->addMinutes(10);
        $client->save();

        // Send via WhatsApp
        $message = "رمز إعادة تعيين كلمة المرور لـ Luban Elgazal: {$resetCode}. صالح لمدة 10 دقائق.";
        
        try {
            $whatsapp = new \App\Services\WhatsAppService();
            $whatsapp->sendMessage($client->phone, $message);
            
            return response()->json([
                'message' => 'تم إرسال رمز إعادة تعيين كلمة المرور إلى هاتفك'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'فشل في إرسال رمز إعادة تعيين كلمة المرور'
            ], 500);
        }
    }

    // ==================== Admin Client 2FA Management ====================

    /**
     * Enable Two Factor Authentication for any client (Admin only)
     */
    public function adminEnableClientTwoFactor(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'client_id' => 'required|exists:clients,id',
            'phone' => 'required|string|max:20',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $client = Client::find($request->client_id);
        $client->phone = $request->phone;
        $client->enableTwoFactor();

        return response()->json([
            'message' => 'تم تفعيل المصادقة الثنائية للعميل بنجاح',
            'client' => [
                'id' => $client->id,
                'name' => $client->first_name . ' ' . $client->last_name,
                'email' => $client->email,
                'phone' => $client->phone,
                'two_factor_enabled' => true
            ]
        ]);
    }

    /**
     * Disable Two Factor Authentication for any client (Admin only)
     */
    public function adminDisableClientTwoFactor(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'client_id' => 'required|exists:clients,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $client = Client::find($request->client_id);
        $client->disableTwoFactor();

        return response()->json([
            'message' => 'تم إلغاء تفعيل المصادقة الثنائية للعميل بنجاح',
            'client' => [
                'id' => $client->id,
                'name' => $client->first_name . ' ' . $client->last_name,
                'email' => $client->email,
                'phone' => $client->phone,
                'two_factor_enabled' => false
            ]
        ]);
    }

    /**
     * Get clients with 2FA status (Admin only)
     */
    public function getClientsWithTwoFactorStatus(Request $request)
    {
        $perPage = $request->get('per_page', 15);
        $clients = Client::select('id', 'first_name', 'last_name', 'email', 'phone', 'two_factor_enabled', 'email_verified', 'is_active')
                        ->paginate($perPage);

        return response()->json([
            'message' => 'قائمة العملاء مع حالة المصادقة الثنائية',
            'clients' => $clients
        ]);
    }

    /**
     * تغيير كلمة مرور العميل من قبل الأدمن
     */
    public function adminChangeClientPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'client_id' => 'required|exists:clients,id',
            'new_password' => 'required|string|min:6',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'فشل في التحقق من البيانات',
                'errors' => $validator->errors()
            ], 422);
        }

        $client = Client::find($request->client_id);
        
        if (!$client) {
            return response()->json([
                'success' => false,
                'message' => 'العميل غير موجود'
            ], 404);
        }

        // تحديث كلمة المرور
        $client->password = Hash::make($request->new_password);
        $client->save();

        return response()->json([
            'success' => true,
            'message' => 'تم تغيير كلمة المرور بنجاح',
            'client' => [
                'id' => $client->id,
                'first_name' => $client->first_name,
                'last_name' => $client->last_name,
                'email' => $client->email,
                'updated_at' => $client->updated_at->format('Y-m-d H:i:s')
            ]
        ]);
    }
}
