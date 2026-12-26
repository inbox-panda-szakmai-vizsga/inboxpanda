<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCustomerOtpRequest;
use App\Http\Requests\UpdateCustomerOtpRequest;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use App\Models\CustomerOtp;
use App\Models\Workspace;
use App\Notifications\CustomerOtpNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerAuthController extends Controller
{
    /**
     * Send OTP to customer's email address.
     *
     * The response is the same for unknown addresses, so it never reveals who
     * is a customer of the workspace.
     */
    public function requestOtp(StoreCustomerOtpRequest $request, Workspace $workspace): JsonResponse
    {
        $customer = Customer::getByEmail(
            $request->validated('email'),
            $workspace->id
        );

        if ($customer) {
            $code = CustomerOtp::generateCode();

            DB::transaction(function () use ($customer, $workspace, $code) {
                $customer->otps()->where(['workspace_id' => $workspace->id])->delete();

                $otp = $customer->otps()->make([
                    'code_hash' => CustomerOtp::hashCode($code),
                    'expires_at' => now()->addMinutes(CustomerOtp::EXPIRES_IN_MINUTES),
                ]);
                $otp->workspace()->associate($workspace);
                $otp->save();
            });

            $customer->notify(new CustomerOtpNotification($code));
        }

        return new JsonResponse(['message' => 'success']);

    }

    /**
     * Validate the OTP and log the customer in.
     *
     * @throws ValidationException
     */
    public function login(UpdateCustomerOtpRequest $request, Workspace $workspace): CustomerResource
    {
        $customer = Customer::getByEmail(
            $request->validated('email'),
            $workspace->id
        );
        $otp = $customer?->otps()->latest('id')->first();
        if (! $otp?->verify($request->validated('code'))) {
            throw ValidationException::withMessages(['code' => 'The provided code is invalid!']);
        }
        $customer->otps()->where(['workspace_id' => $workspace->id])->delete();

        Auth::guard('customer')->login($customer);
        $request->session()->regenerate(true);

        return new CustomerResource($customer);
    }

    /**
     * Get the authenticated customer.
     */
    public function show(Request $request): CustomerResource
    {
        return new CustomerResource($request->user('customer'));
    }

    /**
     * Log out the authenticated customer.
     *
     * Staff share the same session cookie, so the session is regenerated
     * instead of invalidated to keep a staff login in the same browser alive.
     */
    public function logout(Request $request): Response
    {
        Auth::guard('customer')->logout();

        $request->session()->regenerate(true);

        return response()->noContent();
    }
}
