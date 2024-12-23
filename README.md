# 📧 Laravel Email Marketing Platform

A comprehensive email marketing platform built with Laravel 12.x featuring campaign management, subscriber segmentation, and detailed analytics.

## 🚀 Features

- **Campaign Management**: Create, schedule, and manage email campaigns
- **Subscriber Management**: Import, segment, and manage subscriber lists  
- **Template System**: Create and manage email templates
- **Analytics & Reporting**: Detailed campaign performance metrics
- **Queue-based Processing**: Efficient bulk email sending
- **API Authentication**: Secure JWT-based authentication with Laravel Sanctum

## 🛠️ Technology Stack

- **Framework**: Laravel 12.x
- **Database**: SQLite (easily configurable to PostgreSQL/MySQL)
- **Authentication**: Laravel Sanctum (API tokens)
- **Queue System**: Laravel Queues with database driver
- **Email**: Laravel Mail (configurable with SendGrid/Mailgun)
- **Cache**: Database cache driver

## 📋 Installation

1. **Clone and install dependencies**:
```bash
git clone <repository-url>
cd laravel-email-marketing
composer install
```

2. **Environment setup**:
```bash
cp .env.example .env
php artisan key:generate
```

3. **Database setup**:
```bash
php artisan migrate
```

4. **Start the development server**:
```bash
php artisan serve
```

The API will be available at `http://localhost:8000`

## 🔧 Configuration

### Email Configuration

For development, emails are logged to `storage/logs/laravel.log`. For production, configure SendGrid:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.sendgrid.net
MAIL_PORT=587
MAIL_USERNAME=apikey
MAIL_PASSWORD=your_sendgrid_api_key
```

### Queue Configuration

For production, use Redis or database queues:

```bash
php artisan queue:work
```

## 📚 API Documentation

### Authentication Endpoints

```
POST /api/auth/register    # Register new user
POST /api/auth/login       # Login user
GET  /api/auth/user        # Get authenticated user
POST /api/auth/logout      # Logout user
```

### Campaign Endpoints

```
GET    /api/campaigns              # List campaigns
POST   /api/campaigns              # Create campaign
GET    /api/campaigns/{id}         # Get campaign details
PUT    /api/campaigns/{id}         # Update campaign
DELETE /api/campaigns/{id}         # Delete campaign
GET    /api/campaigns/{id}/stats   # Campaign statistics
```

### Request Examples

**Register User**:
```json
POST /api/auth/register
{
  "name": "John Doe",
  "email": "john@example.com",
  "password": "password123",
  "password_confirmation": "password123"
}
```

**Create Campaign**:
```json
POST /api/campaigns
Authorization: Bearer {token}
{
  "name": "Welcome Campaign",
  "subject": "Welcome to our platform!",
  "content": "<h1>Welcome!</h1><p>Thank you for joining us.</p>",
  "scheduled_at": "2024-12-25 10:00:00"
}
```

## 🗄️ Database Schema

### Core Tables

- **users**: User accounts and authentication
- **campaigns**: Email campaigns with metadata and statistics
- **subscribers**: Email subscribers with segmentation data
- **mailing_lists**: Subscriber list management
- **templates**: Reusable email templates
- **campaign_sends**: Individual email send tracking
- **mailing_list_subscriber**: Many-to-many relationship table

### Key Relationships

- User has many Campaigns, Subscribers, MailingLists, Templates
- Campaign belongs to User and Template
- Subscriber belongs to User and has many MailingLists
- CampaignSend tracks individual email deliveries

## 🧪 Testing

Run the test suite:

```bash
php artisan test
```

## 📊 Performance Features

- **Database Indexing**: Optimized queries with proper indexes
- **Eager Loading**: Prevents N+1 query problems
- **Pagination**: Efficient data loading for large datasets
- **Queue Processing**: Background job processing for bulk operations
- **Caching**: Strategic caching for frequently accessed data

## 🔐 Security Features

- **API Authentication**: Laravel Sanctum token-based auth
- **Input Validation**: Comprehensive request validation
- **SQL Injection Protection**: Eloquent ORM protection
- **CORS Configuration**: Proper cross-origin resource sharing
- **Rate Limiting**: API rate limiting (configurable)

## 🚀 Deployment

### Production Checklist

1. **Environment Configuration**:
   - Set `APP_ENV=production`
   - Configure proper database credentials
   - Set up email service (SendGrid/Mailgun)
   - Configure Redis for caching and queues

2. **Optimization**:
   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   composer install --optimize-autoloader --no-dev
   ```

3. **Queue Workers**:
   ```bash
   php artisan queue:work --daemon
   ```

## 📈 Monitoring & Analytics

The platform tracks comprehensive email metrics:

- **Delivery Rates**: Successful email deliveries
- **Open Rates**: Email open tracking
- **Click Rates**: Link click tracking  
- **Bounce Rates**: Failed delivery tracking
- **Unsubscribe Rates**: Opt-out tracking

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Add tests for new functionality
5. Submit a pull request

## 📄 License

This project is open-sourced software licensed under the [MIT license](LICENSE).

---

**Developer**: Toluwagbemiga (tophepzz14@gmail.com)  
**Built with**: Laravel 12.x, SQLite, Laravel Sanctum  
**Purpose**: Email Marketing Platform Backend API