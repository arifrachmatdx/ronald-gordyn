![PD Ronald Gordyn](.github/cover.jpg)

# PD Ronald Gordyn

PD Ronald Gordyn makes ready-made and custom curtains. This system replaces manual records for orders, production, and stock.

Staff record orders with window sizes and full or installment payments. The production team works through production and restock queues, while the owner approves material purchases and tracks revenue from the dashboard.

**Built with:** Laravel, Filament, Filament Shield, Tailwind CSS, MySQL

## Running it

```bash
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```
