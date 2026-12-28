---
title: ArtisanPack UI SEO Documentation Home
---

# ArtisanPack UI SEO Documentation

Welcome to the documentation for **ArtisanPack UI SEO**, a comprehensive Laravel SEO management package. This package provides everything you need to optimize your Laravel application for search engines, including meta tag management, social media optimization, structured data, URL redirects, XML sitemaps, and more.

## Table of Contents

- **Getting Started**
  - [Quick Start Guide](Getting-Started)

- **Installation**
  - [Installation Overview](Installation)
  - [Requirements](Installation-Requirements)
  - [Configuration](Installation-Configuration)

- **Usage**
  - [Usage Overview](Usage)
  - [Meta Tags](Usage-Meta-Tags)
  - [Social Media (Open Graph & Twitter)](Usage-Social-Media)
  - [Schema.org / JSON-LD](Usage-Schema)
  - [Hreflang (Multi-language)](Usage-Hreflang)
  - [Model Integration](Usage-Model-Integration)
  - [AI Features](Usage-Ai-Features)

- **Components**
  - [Components Overview](Components)
  - [Blade Components](Components-Blade-Components)
  - [SEO Meta Editor](Components-Seo-Meta-Editor)
  - [Redirect Manager](Components-Redirect-Manager)
  - [SEO Dashboard](Components-Seo-Dashboard)
  - [Analysis Panel](Components-Analysis-Panel)

- **API Reference**
  - [API Overview](Api)
  - [Models](Api-Models)
  - [Services](Api-Services)
  - [Helper Functions](Api-Helpers)
  - [Events](Api-Events)
  - [Filter Hooks](Api-Filter-Hooks)

- **Advanced**
  - [Advanced Overview](Advanced)
  - [URL Redirects](Advanced-Redirects)
  - [XML Sitemaps](Advanced-Sitemaps)
  - [Robots.txt](Advanced-Robots)
  - [SEO Analysis](Advanced-Analysis)
  - [Caching](Advanced-Caching)
  - [Artisan Commands](Advanced-Artisan-Commands)
  - [Frontend Scaffolding (React & Vue)](Advanced-Frontend-Scaffolding)
  - [llms.txt](Advanced-Llms-Txt)
  - [IndexNow](Advanced-Indexnow)
  - [RSS and Atom Feeds](Advanced-Feeds)
  - [OG Image Generator](Advanced-Og-Image)

- **Upgrade Guides**
  - [Upgrading to 1.9.1](Upgrade-1.9.1)
  - [Upgrading to 1.9.0](Upgrade-1.9.0)
  - [Upgrading to 1.7.0](Upgrade-1.7.0)
  - [Upgrading to 1.5.0](Upgrade-1.5.0)
  - [Upgrading to 1.4.0](Upgrade-1.4.0)
  - [Upgrading to 1.3.0](Upgrade-1.3.0)
  - [Upgrading to 1.2.0](Upgrade-1.2.0)
  - [Upgrading to 1.1.0](Upgrade-1.1.0)

- **[FAQ](Faq)**
- **[Troubleshooting](Troubleshooting)**

## Features

- **Meta Tag Management** - Automatically generate or manually customize meta titles and descriptions for any Eloquent model
- **Social Media Optimization** - Full support for Open Graph (Facebook, LinkedIn), Twitter Cards, Pinterest, and Slack
- **Schema.org / JSON-LD** - 15 built-in schema types with customizable JSON-LD output and a [Schema Type Definitions API](Usage-Schema#schema-type-definitions-api) for dynamic form rendering
- **URL Redirects** - Manage 301/302/307/308 redirects with exact, regex, and wildcard matching
- **XML Sitemaps** - Generate standard, image, video, and news sitemaps with automatic sitemap index
- **Dynamic Robots.txt** - Configure robots.txt with bot-specific rules and automatic sitemap inclusion, or write it to a static file
- **Multi-language Support** - Hreflang tag management for international SEO
- **SEO Analysis** - Built-in content analysis with 9 analyzers for SEO scoring
- **AI Feature Suite** *(v1.2.0)* - Five AI agents for meta title/description generation, content quality scoring, JSON-LD schema suggestion, and hreflang gap analysis — all with Livewire, React, and Vue trigger components. Requires the optional `artisanpack-ui/ai` package (PHP 8.3+, Laravel 12+). See [AI Features](Usage-Ai-Features).
- **Livewire Components** - Pre-built admin UI components for managing all SEO features
- **Blade Components** - Simple view components for rendering SEO tags in your templates
- **React & Vue Components** - Publishable frontend components for React and Vue via the [`seo:install-frontend` command](Advanced-Frontend-Scaffolding)
- **Caching** - Comprehensive caching system for optimal performance
- **Media Library Integration** - Seamless integration with ArtisanPack UI Media Library for social images
- **Filter Hooks** *(v1.3.0)* - Mutate meta tags and sitemap entries before rendering via the `ap.seo.metaTags` and `ap.seo.sitemapEntries` filters. See [Filter Hooks](Api-Filter-Hooks).

## Quick Example

```php
// Add SEO capabilities to any model
use ArtisanPackUI\SEO\Traits\HasSeo;

class Post extends Model
{
    use HasSeo;
}

// Update SEO data
$post->updateSeoMeta([
    'meta_title' => 'My Amazing Post',
    'meta_description' => 'Learn about amazing things in this post.',
    'og_title' => 'My Amazing Post on Social',
    'schema_type' => 'Article',
]);
```

```blade
{{-- Render all SEO tags in your layout --}}
<head>
    <x-seo:meta :model="$post" />
</head>
```

## Requirements

- PHP 8.2 or higher
- Laravel 11, 12, or 13
- Livewire 3.x (for admin components)

## Support

For bugs and feature requests, please open an issue on [GitLab](https://gitlab.com/jacob-martella-web-design/artisanpack-ui/seo/-/issues).

## License

ArtisanPack UI SEO is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
