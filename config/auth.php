<?php

use App\Models\User;

return [

    /*
    |--------------------------------------------------------------------------
    | Authentication Defaults
    |--------------------------------------------------------------------------
    |
    | This option defines the default authentication "guard" and password
    | reset "broker" for your application. You may change these values
    | as required, but they're a perfect start for most applications.
    |
    */

    'defaults' => [
        'guard' => env('AUTH_GUARD', 'web'),
        'passwords' => env('AUTH_PASSWORD_BROKER', 'users'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Authentication Guards
    |--------------------------------------------------------------------------
    |
    | Next, you may define every authentication guard for your application.
    | Of course, a great default configuration has been defined for you
    | which utilizes session storage plus the Eloquent user provider.
    |
    | All authentication guards have a user provider, which defines how the
    | users are actually retrieved out of your database or other storage
    | system used by the application. Typically, Eloquent is utilized.
    |
    | Supported: "session"
    |
    */

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | User Providers
    |--------------------------------------------------------------------------
    |
    | All authentication guards have a user provider, which defines how the
    | users are actually retrieved out of your database or other storage
    | system used by the application. Typically, Eloquent is utilized.
    |
    | If you have multiple user tables or models you may configure multiple
    | providers to represent the model / table. These providers may then
    | be assigned to any extra authentication guards you have defined.
    |
    | Supported: "database", "eloquent"
    |
    */

    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model' => env('AUTH_MODEL', User::class),
        ],

        // 'users' => [
        //     'driver' => 'database',
        //     'table' => 'users',
        // ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Resetting Passwords
    |--------------------------------------------------------------------------
    |
    | These configuration options specify the behavior of Laravel's password
    | reset functionality, including the table utilized for token storage
    | and the user provider that is invoked to actually retrieve users.
    |
    | The expiry time is the number of minutes that each reset token will be
    | considered valid. This security feature keeps tokens short-lived so
    | they have less time to be guessed. You may change this as needed.
    |
    | The throttle setting is the number of seconds a user must wait before
    | generating more password reset tokens. This prevents the user from
    | quickly generating a very large amount of password reset tokens.
    |
    */

    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table' => env('AUTH_PASSWORD_RESET_TOKEN_TABLE', 'password_reset_tokens'),
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Password Confirmation Timeout
    |--------------------------------------------------------------------------
    |
    | Here you may define the amount of seconds before a password confirmation
    | window expires and users are asked to re-enter their password via the
    | confirmation screen. By default, the timeout lasts for three hours.
    |
    */

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

    /*
    |--------------------------------------------------------------------------
    | Email Verification
    |--------------------------------------------------------------------------
    |
    | Password sign-ups must verify their email before using the app. Set
    | MAIL_VERIFICATION_REQUIRED=false to switch this off if mail is broken:
    | everyone is then treated as verified and no verification emails go out.
    |
    */

    'verification_required' => (bool) env('MAIL_VERIFICATION_REQUIRED', true),

    /*
    |--------------------------------------------------------------------------
    | Sign-up and password reset limits (card 5532)
    |--------------------------------------------------------------------------
    |
    | Per IP address, for POST /register, /forgot-password, /login and
    | /reset-password (AppServiceProvider::configureAccountLimits). The last
    | one is wrong passwords for one email address, from anywhere (LoginRequest).
    |
    | The second group is per account (card 7609): the forms that ask for the
    | current password, new email addresses, and verification mails. The last
    | one counts mails to one address, whichever account asks for them.
    |
    */

    'account_limits' => [
        'register_per_hour' => (int) (env('AUTH_REGISTER_PER_HOUR') ?: 5),
        'password_resets_per_minute' => (int) (env('AUTH_PASSWORD_RESETS_PER_MINUTE') ?: 6),
        'logins_per_minute' => (int) (env('AUTH_LOGINS_PER_MINUTE') ?: 20),
        'new_passwords_per_minute' => (int) (env('AUTH_NEW_PASSWORDS_PER_MINUTE') ?: 10),
        'wrong_passwords_per_hour' => (int) (env('AUTH_WRONG_PASSWORDS_PER_HOUR') ?: 50),

        'account_changes_per_minute' => (int) (env('AUTH_ACCOUNT_CHANGES_PER_MINUTE') ?: 6),
        'email_changes_per_day' => (int) (env('AUTH_EMAIL_CHANGES_PER_DAY') ?: 5),
        'verification_mails_per_minute' => (int) (env('AUTH_VERIFICATION_MAILS_PER_MINUTE') ?: 6),
        'verification_mails_per_day' => (int) (env('AUTH_VERIFICATION_MAILS_PER_DAY') ?: 15),
        'verification_mails_per_address_per_day' => (int) (env('AUTH_VERIFICATION_MAILS_PER_ADDRESS_PER_DAY') ?: 10),
    ],

    // Refuse new passwords that are in known leaks. Off in tests.
    'leaked_password_check' => filter_var(env('AUTH_LEAKED_PASSWORD_CHECK', true), FILTER_VALIDATE_BOOL),

];
