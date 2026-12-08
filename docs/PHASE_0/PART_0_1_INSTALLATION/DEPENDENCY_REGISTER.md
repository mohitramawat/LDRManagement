# Dependency Register — Part 0.1

## 1. Direct Composer Dependencies (`composer show --direct`)

### Runtime (`require`)
| Package | Version | Purpose |
|---|---|---|
| `laravel/framework` | `13.45.0` | Core PHP web framework |
| `laravel/fortify` | `1.44.0` | Authentication backend (login, logout, password reset, email verification, rate limiting) |
| `spatie/laravel-permission` | `8.6.0` | Role & permission management foundation |
| `laravel/tinker` | `3.2.0` | Interactive REPL |

### Development (`require-dev`)
| Package | Version | Purpose |
|---|---|---|
| `fakerphp/faker` | `1.24.1` | Test data generation |
| `laravel/pail` | `1.3.0` | Log tailing |
| `laravel/pao` | `1.1.6` | Agent-optimized test output |
| `laravel/pint` | `1.32.3` | PSR-12 / Laravel code style formatter |
| `mockery/mockery` | `1.6.15` | Test mocking |
| `nunomaduro/collision` | `8.9.6` | CLI error reporting |
| `phpunit/phpunit` | `12.5.47` | Automated test runner |

## 2. NPM Dependencies (`npm list --depth=0`)

| Package | Version | Type | Purpose |
|---|---|---|---|
| `alpinejs` | `3.17.6` | Dependency | Lightweight interactive UI behavior |
| `@tailwindcss/vite` | `4.3.5` | DevDependency | Tailwind CSS v4 Vite integration |
| `tailwindcss` | `4.3.5` | DevDependency | Utility CSS for management & auth interfaces |
| `vite` | `8.4.1` | DevDependency | Frontend bundler |
| `laravel-vite-plugin` | `3.2.1` | DevDependency | Laravel Vite integration & font bundling |
| `concurrently` | `10.1.0` | DevDependency | Concurrent dev scripts |

## 3. Public Website CDN Dependencies (Preserved)

- Tailwind CSS Play CDN (`https://cdn.tailwindcss.com`)
- Swiper.js v11 (`https://cdn.jsdelivr.net/npm/swiper@11/...`)
- Font Awesome 6.5.1 (`https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css`)
- Google Fonts (`Montserrat`, `Open Sans`, `Inter`)
