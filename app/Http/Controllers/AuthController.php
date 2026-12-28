<?php

namespace App\Http\Controllers;


use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Throwable;

class AuthController extends Controller
{
    private const VERIFY_SESSION = 'pending_registration_id';
    private const RESET_SESSION = 'pending_password_reset_id';
    private const CODE_LIFETIME = 10;
    private const RESEND_SECONDS = 60;
    private const MAX_ATTEMPTS = 5;

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'يرجى إدخال البريد الإلكتروني.',
            'email.email' => 'صيغة البريد الإلكتروني غير صحيحة.',
            'password.required' => 'يرجى إدخال كلمة المرور.',
        ]);

        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        $user = Auth::user();

        if (!$user->hasVerifiedEmail()) {
            try {
                $pendingId = $this->createPendingRecord(
                    name: $user->name,
                    email: $user->email,
                    password: $user->password,
                    purpose: 'legacy_verification',
                    userId: $user->id
                );
            } catch (Throwable $exception) {
                Auth::logout();

                Log::error('Could not create legacy verification record.', [
                    'user_id' => $user->id,
                    'exception' => $exception->getMessage(),
                ]);

                return redirect()->route('login')
                    ->withErrors(['email' => 'تعذر بدء التحقق حاليًا. يرجى المحاولة مجددًا.']);
            }

            Auth::logout();

            $request->session()->put(self::VERIFY_SESSION, $pendingId);

            $sent = $this->sendPendingCode($pendingId);

            return redirect()->route('verification.notice')->with(
                $sent ? 'status' : 'mail_error',
                $sent
                    ? 'تم إرسال رمز التحقق إلى بريدك الإلكتروني.'
                    : 'تعذر إرسال الرمز الآن. يمكنك إعادة المحاولة بعد قليل.'
            );
        }

        return $this->redirectAfterLogin($user);
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => [
                'required',
                'email',
                'max:255',
                'unique:users,email',
                'unique:pending_registrations,email',
            ],
            'password' => [
                'required',
                'confirmed',
                PasswordRule::min(8),
            ],
        ], [
            'name.required' => 'يرجى إدخال الاسم.',
            'email.required' => 'يرجى إدخال البريد الإلكتروني.',
            'email.email' => 'صيغة البريد الإلكتروني غير صحيحة.',
            'email.unique' => 'هذا البريد مسجل أو قيد التحقق بالفعل.',
            'password.required' => 'يرجى إدخال كلمة المرور.',
            'password.confirmed' => 'تأكيد كلمة المرور غير متطابق.',
            'password.min' => 'يجب ألا تقل كلمة المرور عن 8 أحرف.',
        ]);

        $pendingId = $this->createPendingRecord(
            name: $data['name'],
            email: $data['email'],
            password: Hash::make($data['password']),
            purpose: 'registration'
        );

        $request->session()->put(self::VERIFY_SESSION, $pendingId);

        $sent = $this->sendPendingCode($pendingId);

        return redirect()->route('verification.notice')->with(
            $sent ? 'status' : 'mail_error',
            $sent
                ? 'تم إرسال رمز التحقق إلى بريدك الإلكتروني.'
                : 'تعذر إرسال الرمز الآن. يمكنك إعادة المحاولة بعد قليل.'
        );
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    /*
    |--------------------------------------------------------------------------
    | Email verification
    |--------------------------------------------------------------------------
    */

    public function verificationNotice(Request $request)
    {
        $pendingId = $request->session()->get(self::VERIFY_SESSION);

        if (!$pendingId) {
            if (Auth::check() && Auth::user()->hasVerifiedEmail()) {
                return $this->redirectAfterLogin(Auth::user());
            }

            return redirect()->route('register')
                ->withErrors(['email' => 'يرجى بدء التسجيل أو تسجيل الدخول أولًا.']);
        }

        $pending = DB::table('pending_registrations')
            ->where('id', $pendingId)
            ->first();

        if (!$pending || !in_array($pending->purpose, [
            'registration',
            'legacy_verification',
            'email_change',
        ], true)) {
            $request->session()->forget(self::VERIFY_SESSION);

            return redirect()->route('register')
                ->withErrors(['email' => 'عملية التحقق غير موجودة أو انتهت. يرجى المحاولة مجددًا.']);
        }

        return view('auth.verify-email', [
            'pendingEmail' => $pending->email,
        ]);
    }

    public function verifyEmailCode(Request $request)
    {
        $request->validate([
            'code' => ['required', 'regex:/^[0-9]{6}$/'],
        ], [
            'code.required' => 'يرجى إدخال رمز التحقق.',
            'code.regex' => 'يجب أن يتكون الرمز من 6 أرقام.',
        ]);

        $pendingId = $request->session()->get(self::VERIFY_SESSION);

        if (!$pendingId) {
            return redirect()->route('register')
                ->withErrors(['code' => 'لا توجد عملية تحقق نشطة.']);
        }

        $result = DB::transaction(function () use ($pendingId, $request) {
            $pending = DB::table('pending_registrations')
                ->where('id', $pendingId)
                ->lockForUpdate()
                ->first();

            if (!$pending) {
                return ['status' => 'missing'];
            }

            if (!in_array($pending->purpose, [
                'registration',
                'legacy_verification',
                'email_change',
            ], true)) {
                return ['status' => 'invalid'];
            }

            if (!$pending->last_sent_at ||
                now()->greaterThan($pending->expires_at)) {
                return ['status' => 'expired'];
            }

            if ((int) $pending->attempts >= self::MAX_ATTEMPTS) {
                return ['status' => 'locked'];
            }

            if (!Hash::check($request->input('code'), $pending->code_hash)) {
                DB::table('pending_registrations')
                    ->where('id', $pendingId)
                    ->increment('attempts');

                return ['status' => 'incorrect'];
            }

            if ($pending->purpose === 'registration') {
                // منع إنشاء حساب مكرر إذا سُجل البريد أثناء انتظار التحقق.
                if (User::where('email', $pending->email)->exists()) {
                    return ['status' => 'email_exists'];
                }

                $user = User::create([
                    'name' => $pending->name,
                    'email' => $pending->email,
                    'password' => $pending->password,
                ]);

                $user->forceFill([
                    'email_verified_at' => now(),
                ])->save();
            } else {
                $user = User::find($pending->user_id);

                if (!$user) {
                    return ['status' => 'missing'];
                }

               if ($pending->purpose === 'email_change') {
    $emailInUse = User::where('email', $pending->email)
        ->where('id', '!=', $user->id)
        ->exists();

    if ($emailInUse) {
        return ['status' => 'email_exists'];
    }

    $user->email = $pending->email;
    $user->name = $pending->name;
}

                $user->email_verified_at = now();
                $user->save();
            }

            DB::table('pending_registrations')
                ->where('id', $pendingId)
                ->delete();

            return [
                'status' => 'success',
                'user_id' => $user->id,
            ];
        }, 3);

        if ($result['status'] !== 'success') {
            $messages = [
                'missing' => 'لم نعثر على عملية التحقق. يرجى البدء من جديد.',
                'expired' => 'انتهت صلاحية الرمز. اطلب رمزًا جديدًا.',
                'locked' => 'استنفدت المحاولات الخمس. اطلب رمزًا جديدًا.',
                'incorrect' => 'رمز التحقق غير صحيح.',
                'invalid' => 'نوع عملية التحقق غير صالح.',
                'email_exists' => 'هذا البريد أصبح مستخدمًا بالفعل. استخدم بريدًا آخر.',
            ];

            if ($result['status'] === 'missing') {
                $request->session()->forget(self::VERIFY_SESSION);
            }

            return back()->withErrors([
                'code' => $messages[$result['status']] ?? 'تعذر التحقق من الرمز.',
            ]);
        }

        $request->session()->forget(self::VERIFY_SESSION);

        $user = User::findOrFail($result['user_id']);

        Auth::login($user);
        $request->session()->regenerate();

        return $this->redirectAfterLogin($user)
            ->with('status', 'تم تأكيد البريد الإلكتروني بنجاح.');
    }

    public function resendVerificationCode(Request $request)
    {
        $pendingId = $request->session()->get(self::VERIFY_SESSION);

        if (!$pendingId) {
            return redirect()->route('register')
                ->withErrors(['code' => 'لا توجد عملية تحقق نشطة.']);
        }

        $pending = DB::table('pending_registrations')
            ->where('id', $pendingId)
            ->first();

        if (!$pending) {
            $request->session()->forget(self::VERIFY_SESSION);

            return redirect()->route('register')
                ->withErrors(['code' => 'انتهت جلسة التحقق. يرجى المحاولة مجددًا.']);
        }

        if (!in_array($pending->purpose, [
            'registration',
            'legacy_verification',
            'email_change',
        ], true)) {
            return back()->withErrors(['code' => 'نوع عملية التحقق غير صالح.']);
        }

        $rateLimitKey = 'verification-resend:' . $pendingId;

        if (RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
            $minutes = (int) ceil(RateLimiter::availableIn($rateLimitKey) / 60);

            return back()->withErrors([
                'code' => "تجاوزت عدد طلبات إعادة الإرسال. حاول بعد {$minutes} دقيقة.",
            ]);
        }

        if ($pending->last_sent_at) {
            $nextAllowedAt = \Illuminate\Support\Carbon::parse(
                $pending->last_sent_at
            )->addSeconds(self::RESEND_SECONDS);

            if (now()->lt($nextAllowedAt)) {
                $remaining = (int) now()->diffInSeconds($nextAllowedAt);

                return back()->withErrors([
                    'code' => "يرجى الانتظار {$remaining} ثانية قبل طلب رمز جديد.",
                ]);
            }
        }

        $sent = $this->sendPendingCode($pendingId);

        if (!$sent) {
            return back()->withErrors([
                'code' => 'تعذر إرسال الرسالة. لم يتم إلغاء الرمز السابق.',
            ]);
        }

        RateLimiter::hit($rateLimitKey, 3600);

        return back()->with('status', 'تم إرسال رمز تحقق جديد إلى بريدك الإلكتروني.');
    }

    /*
    |--------------------------------------------------------------------------
    | Password reset by OTP
    |--------------------------------------------------------------------------
    */

    public function showForgotPassword()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ], [
            'email.required' => 'يرجى إدخال البريد الإلكتروني.',
            'email.email' => 'صيغة البريد الإلكتروني غير صحيحة.',
        ]);

        $user = User::where('email', $data['email'])->first();

        if (!$user) {
            return back()->withErrors([
                'email' => 'لم نعثر على حساب بهذا البريد الإلكتروني.',
            ])->onlyInput('email');
        }

        if (!$user->hasVerifiedEmail()) {
            return back()->withErrors([
                'email' => 'يرجى تأكيد بريدك الإلكتروني قبل استعادة كلمة المرور.',
            ])->onlyInput('email');
        }

        $pendingId = $this->createPendingRecord(
            name: $user->name,
            email: $user->email,
            password: $user->password,
            purpose: 'password_reset',
            userId: $user->id
        );

        $request->session()->put(self::RESET_SESSION, $pendingId);

        $sent = $this->sendPendingCode($pendingId);

        if (!$sent) {
            return back()->withErrors([
                'email' => 'تعذر إرسال رمز الاستعادة الآن. يرجى المحاولة بعد قليل.',
            ])->onlyInput('email');
        }

        return redirect()->route('password.reset')
            ->with('status', 'أرسلنا رمز استعادة كلمة المرور إلى بريدك الإلكتروني.');
    }

    public function showResetPassword(Request $request)
    {
        $pendingId = $request->session()->get(self::RESET_SESSION);

        if (!$pendingId) {
            return redirect()->route('password.request')
                ->withErrors(['email' => 'يرجى طلب رمز استعادة جديد أولًا.']);
        }

        $pending = DB::table('pending_registrations')
            ->where('id', $pendingId)
            ->where('purpose', 'password_reset')
            ->first();

        if (!$pending) {
            $request->session()->forget(self::RESET_SESSION);

            return redirect()->route('password.request')
                ->withErrors(['email' => 'انتهت عملية الاستعادة. يرجى البدء من جديد.']);
        }

        return view('auth.reset-password', [
            'pendingEmail' => $pending->email,
        ]);
    }

    public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'regex:/^[0-9]{6}$/'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ], [
            'code.required' => 'يرجى إدخال رمز الاستعادة.',
            'code.regex' => 'يجب أن يتكون الرمز من 6 أرقام.',
            'password.required' => 'يرجى إدخال كلمة المرور الجديدة.',
            'password.confirmed' => 'تأكيد كلمة المرور غير متطابق.',
            'password.min' => 'يجب ألا تقل كلمة المرور عن 8 أحرف.',
        ]);

        $pendingId = $request->session()->get(self::RESET_SESSION);

        if (!$pendingId) {
            return redirect()->route('password.request')
                ->withErrors(['email' => 'انتهت جلسة الاستعادة. اطلب رمزًا جديدًا.']);
        }

        $result = DB::transaction(function () use ($pendingId, $data) {
            $pending = DB::table('pending_registrations')
                ->where('id', $pendingId)
                ->where('purpose', 'password_reset')
                ->lockForUpdate()
                ->first();

            if (!$pending) {
                return ['status' => 'missing'];
            }

            if (!$pending->last_sent_at ||
                now()->greaterThan($pending->expires_at)) {
                return ['status' => 'expired'];
            }

            if ((int) $pending->attempts >= self::MAX_ATTEMPTS) {
                return ['status' => 'locked'];
            }

            if (!Hash::check($data['code'], $pending->code_hash)) {
                DB::table('pending_registrations')
                    ->where('id', $pendingId)
                    ->increment('attempts');

                return ['status' => 'incorrect'];
            }

            $user = User::find($pending->user_id);

            if (!$user || $user->email !== $pending->email) {
                return ['status' => 'missing'];
            }

            // تعيين كلمة المرور كنص عادي؛ نموذج User يتولى تشفيرها عبر hashed cast.
            $user->password = $data['password'];
            $user->setRememberToken(Str::random(60));
            $user->save();

            DB::table('pending_registrations')
                ->where('id', $pendingId)
                ->delete();

            return ['status' => 'success'];
        }, 3);

        if ($result['status'] !== 'success') {
            $messages = [
                'missing' => 'عملية الاستعادة غير موجودة. اطلب رمزًا جديدًا.',
                'expired' => 'انتهت صلاحية الرمز. اطلب رمزًا جديدًا.',
                'locked' => 'استنفدت المحاولات الخمس. اطلب رمزًا جديدًا.',
                'incorrect' => 'رمز الاستعادة غير صحيح.',
            ];

            if ($result['status'] === 'missing') {
                $request->session()->forget(self::RESET_SESSION);
            }

            return back()->withErrors([
                'code' => $messages[$result['status']] ?? 'تعذر تغيير كلمة المرور.',
            ]);
        }

        $request->session()->forget(self::RESET_SESSION);

        return redirect()->route('login')
            ->with('status', 'تم تغيير كلمة المرور بنجاح. يمكنك تسجيل الدخول الآن.');
    }

    /*
    |--------------------------------------------------------------------------
    | Profile
    |--------------------------------------------------------------------------
    */

    public function profile()
    {
        return view('auth.profile');
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => [
                'required',
                'email',
                'max:255',
                'unique:users,email,' . $user->id,
                'unique:pending_registrations,email',
            ],
        ], [
            'name.required' => 'يرجى إدخال الاسم.',
            'email.required' => 'يرجى إدخال البريد الإلكتروني.',
            'email.email' => 'صيغة البريد الإلكتروني غير صحيحة.',
            'email.unique' => 'هذا البريد مستخدم أو قيد التحقق بالفعل.',
        ]);

        $emailChanged = strtolower($user->email) !== strtolower($data['email']);

        if (!$emailChanged) {
            $user->name = $data['name'];
            $user->save();

            return back()->with('status', 'تم تحديث بيانات الحساب بنجاح.');
        }

        $pendingId = $this->createPendingRecord(
            name: $data['name'],
            email: $data['email'],
            password: $user->password,
            purpose: 'email_change',
            userId: $user->id
        );

        $request->session()->put(self::VERIFY_SESSION, $pendingId);

        $sent = $this->sendPendingCode($pendingId);

        if (!$sent) {
            return back()->withErrors([
                'email' => 'تعذر إرسال رمز التحقق. بقي بريدك الحالي فعالًا.',
            ]);
        }

        // لا نغير البريد الحالي قبل تأكيد البريد الجديد.
        $user->name = $data['name'];
        $user->save();

        return redirect()->route('verification.notice')
            ->with('status', 'أرسلنا رمز التحقق إلى بريدك الجديد. سيظل بريدك الحالي فعالًا حتى التأكيد.');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ], [
            'current_password.required' => 'يرجى إدخال كلمة المرور الحالية.',
            'current_password.current_password' => 'كلمة المرور الحالية غير صحيحة.',
            'password.confirmed' => 'تأكيد كلمة المرور غير متطابق.',
            'password.min' => 'يجب ألا تقل كلمة المرور عن 8 أحرف.',
        ]);

        $user = $request->user();
        $user->password = $data['password'];
        $user->save();

        return back()->with('status', 'تم تغيير كلمة المرور بنجاح.');
    }

    /*
    |--------------------------------------------------------------------------
    | Shared OTP helpers
    |--------------------------------------------------------------------------
    */

    private function createPendingRecord(
        string $name,
        string $email,
        string $password,
        string $purpose,
        ?int $userId = null
    ): int {
        return DB::transaction(function () use (
            $name,
            $email,
            $password,
            $purpose,
            $userId
        ) {
            $existing = DB::table('pending_registrations')
                ->where('email', $email)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                $sameOperation = $existing->purpose === $purpose
                    && (int) $existing->user_id === (int) $userId;

                if (!$sameOperation) {
                    throw ValidationException::withMessages([
                        'email' => 'هذا البريد مرتبط بعملية أخرى قيد التحقق.',
                    ]);
                }

                DB::table('pending_registrations')
                    ->where('id', $existing->id)
                    ->update([
                        'name' => $name,
                        'password' => $password,
                        'updated_at' => now(),
                    ]);

                return (int) $existing->id;
            }

            return (int) DB::table('pending_registrations')->insertGetId([
                'user_id' => $userId,
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'purpose' => $purpose,
                'code_hash' => Hash::make(Str::random(40)),
                'expires_at' => now(),
                'last_sent_at' => null,
                'attempts' => 0,
                'resend_count' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }, 3);
    }

    private function sendPendingCode(int $pendingId): bool
    {
        $pending = DB::table('pending_registrations')
            ->where('id', $pendingId)
            ->first();

        if (!$pending) {
            return false;
        }

        // يمنع إرسال رمز جديد قبل مرور دقيقة من آخر إرسال ناجح.
        if ($pending->last_sent_at) {
            $nextAllowedAt = \Illuminate\Support\Carbon::parse(
                $pending->last_sent_at
            )->addSeconds(self::RESEND_SECONDS);

            if (now()->lt($nextAllowedAt)) {
                return false;
            }
        }

        $code = (string) random_int(100000, 999999);

        $subject = $pending->purpose === 'password_reset'
            ? 'رمز استعادة كلمة المرور | MOZH.ERA'
            : 'رمز التحقق | MOZH.ERA';

        $messageText = $pending->purpose === 'password_reset'
            ? "وصلنا طلب استعادة كلمة المرور لحسابك في متجر مزهرة MOZH.ERA.\n\nرمز الاستعادة:\n{$code}\n\nالرمز صالح لمدة 10 دقائق. إذا لم تطلب الاستعادة، فتجاهل هذه الرسالة."
            : "مرحبًا بك في متجر مزهرة MOZH.ERA.\n\nرمز التحقق:\n{$code}\n\nالرمز صالح لمدة 10 دقائق. لا تشاركه مع أي شخص.";

        try {
            Mail::raw($messageText, function ($message) use ($pending, $subject) {
                $message->to($pending->email)->subject($subject);
            });
        } catch (Throwable $exception) {
            Log::warning('MOZH.ERA OTP email could not be sent.', [
                'pending_id' => $pendingId,
                'purpose' => $pending->purpose,
                'exception' => $exception->getMessage(),
            ]);

            return false;
        }

        // لا نستبدل الرمز السابق إلا بعد نجاح إرسال الرسالة.
        DB::table('pending_registrations')
            ->where('id', $pendingId)
            ->update([
                'code_hash' => Hash::make($code),
                'expires_at' => now()->addMinutes(self::CODE_LIFETIME),
                'last_sent_at' => now(),
                'attempts' => 0,
                'resend_count' => DB::raw('resend_count + 1'),
                'updated_at' => now(),
            ]);

        return true;
    }

    private function redirectAfterLogin(User $user)
    {
        return redirect()->route(
            $user->role === 'admin' ? 'admin.dashboard' : 'home'
        );
    }
}
