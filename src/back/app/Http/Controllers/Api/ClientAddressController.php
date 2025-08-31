<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClientAddress;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;

class ClientAddressController extends Controller
{
    /**
     * عرض عناوين العميل المصادق عليه
     */
    public function index(Request $request)
    {
        $client = $request->user();
        
        if (!$client) {
            return response()->json([
                'success' => false,
                'message' => 'غير مصرح - يجب تسجيل الدخول أولاً'
            ], 401);
        }

        $addresses = $client->addresses;
        
        if ($addresses->isEmpty()) {
            return response()->json([
                'success' => true,
                'message' => 'لا توجد عناوين مسجلة',
                'data' => []
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'تم استرجاع العناوين بنجاح',
            'data' => $addresses
        ]);
    }

    /**
     * إضافة عنوان جديد للعميل المصادق عليه
     */
    public function store(Request $request)
    {
        $client = $request->user();
        
        if (!$client) {
            return response()->json([
                'success' => false,
                'message' => 'غير مصرح - يجب تسجيل الدخول أولاً'
            ], 401);
        }

        $validator = Validator::make($request->all(), [
            'address_line1' => 'required|string|max:255',
            'address_line2' => 'nullable|string|max:255',
            'city' => 'required|string|max:100',
            'state' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:20',
            'country' => 'required|string|max:100',
            'is_default' => 'boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'فشل في التحقق من البيانات',
                'errors' => $validator->errors()
            ], 422);
        }

        // إذا كان العنوان الجديد هو الافتراضي، نجعل كل العناوين الأخرى غير افتراضية
        if ($request->get('is_default', false)) {
            $client->addresses()->update(['is_default' => false]);
        }
        // إذا كان هذا أول عنوان، نجعله افتراضي
        elseif ($client->addresses()->count() === 0) {
            $request->merge(['is_default' => true]);
        }

        $address = $client->addresses()->create($request->all());

        return response()->json([
            'success' => true,
            'message' => 'تم إضافة العنوان بنجاح',
            'data' => $address
        ], 201);
    }

    /**
     * تحديث عنوان العميل المصادق عليه
     */
    public function update(Request $request, $id)
    {
        $client = $request->user();
        
        if (!$client) {
            return response()->json([
                'success' => false,
                'message' => 'غير مصرح - يجب تسجيل الدخول أولاً'
            ], 401);
        }

        $validator = Validator::make($request->all(), [
            'address_line1' => 'required|string|max:255',
            'address_line2' => 'nullable|string|max:255',
            'city' => 'required|string|max:100',
            'state' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:20',
            'country' => 'required|string|max:100',
            'is_default' => 'boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'فشل في التحقق من البيانات',
                'errors' => $validator->errors()
            ], 422);
        }

        $address = ClientAddress::find($id);
        
        if (!$address) {
            return response()->json([
                'success' => false,
                'message' => 'العنوان غير موجود'
            ], 404);
        }

        // التحقق من أن العنوان يخص العميل المصادق عليه
        if ((string)$address->client_id !== (string)$client->id) {
            return response()->json([
                'success' => false,
                'message' => 'غير مصرح لك بتعديل هذا العنوان'
            ], 403);
        }

        // إذا كان العنوان المحدث هو الافتراضي، نجعل كل العناوين الأخرى غير افتراضية
        if ($request->get('is_default', false)) {
            $client->addresses()->where('id', '!=', $id)->update(['is_default' => false]);
        }

        $address->update($request->all());

        return response()->json([
            'success' => true,
            'message' => 'تم تحديث العنوان بنجاح',
            'data' => $address
        ]);
    }

    /**
     * تحديث عنوان العميل من قبل الأدمن
     */
    public function adminUpdateAddress(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'address_line1' => 'required|string|max:255',
            'address_line2' => 'nullable|string|max:255',
            'city' => 'required|string|max:100',
            'state' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:20',
            'country' => 'required|string|max:100',
            'is_default' => 'boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'فشل في التحقق من البيانات',
                'errors' => $validator->errors()
            ], 422);
        }

        $address = ClientAddress::find($id);
        
        if (!$address) {
            return response()->json([
                'success' => false,
                'message' => 'العنوان غير موجود'
            ], 404);
        }

        // إذا كان العنوان المحدث هو الافتراضي، نجعل كل العناوين الأخرى غير افتراضية
        if ($request->get('is_default', false)) {
            ClientAddress::where('client_id', $address->client_id)
                        ->where('id', '!=', $id)
                        ->update(['is_default' => false]);
        }

        $address->update($request->all());

        return response()->json([
            'success' => true,
            'message' => 'تم تحديث العنوان بنجاح',
            'data' => $address
        ]);
    }

    /**
     * حذف عنوان العميل المصادق عليه
     */
    public function destroy(Request $request, $id)
    {
        $client = $request->user();
        
        if (!$client) {
            return response()->json([
                'success' => false,
                'message' => 'غير مصرح - يجب تسجيل الدخول أولاً'
            ], 401);
        }

        $address = ClientAddress::find($id);
        
        if (!$address) {
            return response()->json([
                'success' => false,
                'message' => 'العنوان غير موجود'
            ], 404);
        }

        // التحقق من أن العنوان يخص العميل المصادق عليه
        if ((string)$client->id !== (string)$address->client_id) {
            return response()->json([
                'success' => false,
                'message' => 'غير مصرح لك بحذف هذا العنوان'
            ], 403);
        }

        $wasDefault = $address->is_default;
        $address->delete();

        // إذا كان العنوان المحذوف هو الافتراضي، نجعل أول عنوان متبقي هو الافتراضي
        if ($wasDefault) {
            $firstAddress = $client->addresses()->first();
            if ($firstAddress) {
                $firstAddress->update(['is_default' => true]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'تم حذف العنوان بنجاح'
        ]);
    }
} 