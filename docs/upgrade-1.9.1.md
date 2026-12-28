---
title: Upgrading to 1.9.1
---

# Upgrading to 1.9.1

This is a security release. Upgrade as soon as you can.

## Summary

- **Security**: SEO API endpoints check permissions, not only that a user is signed in.
- **Security**: Captured parts of a URL can't send visitors to another site. A placeholder in a redirect's host can only fill subdomain labels in front of a fixed domain name.

## Upgrade Steps

### 1. Update the package

```bash
composer update artisanpack-ui/seo
```

### 2. Define who can manage redirects

Skip this step if you don't use the redirect API or the React and Vue redirect manager.

```php
use Illuminate\Support\Facades\Gate;

Gate::define('manage-redirects', fn ($user) => $user->isAdmin());
```

To use another ability name, set `seo.redirects.authorization_ability`. The API requires the ability even when `seo.redirects.authorization_enabled` is `false`. That setting only affects the Livewire component.

### 3. Give each SEO model a policy

Skip this step if you don't use the SEO API or the React and Vue editors. The meta, schema and analysis endpoints ask the record's policy:

- `view` to read SEO data and saved analysis
- `update` to save SEO data and to run analysis

```php
class PostPolicy
{
    public function view(User $user, Post $post): bool
    {
        return $user->can('edit posts');
    }

    public function update(User $user, Post $post): bool
    {
        return $user->can('edit posts');
    }
}
```

SEO data can describe unpublished records, so check that `view` is right for drafts too.

### 4. Turn off the API if you don't use it

```php
// In config/seo.php
'api' => [
    'enabled' => false,
],
```

### 5. Rebuild your caches

If you cache config or routes, rebuild them after changing the settings. A setting such as `seo.api.enabled` has no effect until you do.

```bash
php artisan config:cache
php artisan route:cache
```

### 6. Check your redirects

If your site allowed open registration, look through your redirects and SEO settings for changes you didn't make.

Wildcard and regex rules whose host comes entirely from the visitor's URL, such as `https://$1`, no longer redirect.

## Troubleshooting

**The React or Vue editor returns a `403`.** The model has no policy, or the policy denies the user. See step 3.

**The redirect manager returns a `403`.** The `manage-redirects` ability isn't defined, or it denies the user. See step 2.
