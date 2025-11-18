# Vercel Deployment Guide for KLiK Social Media Website

## Understanding the DEPLOYMENT_NOT_FOUND Error

### What Happened?

The `DEPLOYMENT_NOT_FOUND` error occurs when Vercel cannot find or access your deployment. This typically happens because:

1. **Missing Configuration**: Your project lacks a `vercel.json` file that tells Vercel how to handle PHP files
2. **Incorrect Project Structure**: Traditional PHP apps expect a web server (Apache/Nginx), but Vercel uses serverless functions
3. **No Entry Point**: Vercel doesn't know which file to execute when a request comes in

### Root Cause Analysis

**What the code was doing:**
- Your PHP application was designed for traditional hosting where:
  - Apache/Nginx directly serves PHP files
  - File paths map directly to URLs (`/index.php` → `index.php`)
  - Includes work with relative paths from the document root

**What it needed to do:**
- Vercel requires:
  - A `vercel.json` configuration file
  - An API entry point (`api/index.php`) that routes requests
  - Explicit routing rules for PHP files
  - Serverless function structure

**What triggered the error:**
- Vercel tried to deploy but couldn't find a valid deployment configuration
- Without `vercel.json`, Vercel doesn't know how to handle PHP requests
- The deployment may have been created but failed to build/configure properly

**The misconception:**
- Assuming Vercel would automatically detect and serve PHP files like a traditional web server
- Not understanding that Vercel uses serverless functions, not traditional file serving

## The Fix

### Files Created:

1. **`vercel.json`**: Main configuration file that tells Vercel:
   - How to build PHP files (using `@vercel/php`)
   - How to route requests to the correct files
   - Which files to serve statically vs. process as PHP

2. **`api/index.php`**: Serverless function entry point that:
   - Intercepts all requests
   - Routes them to the appropriate PHP files
   - Handles the directory structure differences

3. **`.vercelignore`**: Excludes unnecessary files from deployment

## Deployment Steps

### 1. Install Vercel CLI (if not already installed)
```bash
npm install -g vercel
```

### 2. Link Your Project
```bash
cd KLiK-SocialMediaWebsite
vercel login
vercel link
```

### 3. Configure Environment Variables
You'll need to set your database connection as environment variables since `localhost` won't work on Vercel:

```bash
vercel env add DB_HOST
vercel env add DB_USER
vercel env add DB_PASSWORD
vercel env add DB_NAME
```

Or set them in the Vercel dashboard under Project Settings → Environment Variables.

### 4. Update Database Configuration

You'll need to modify `includes/dbh.inc.php` to use environment variables:

```php
<?php
$serverName = getenv('DB_HOST') ?: 'localhost';
$dBUsername = getenv('DB_USER') ?: 'root';
$dBPassword = getenv('DB_PASSWORD') ?: '';
$dBName = getenv('DB_NAME') ?: 'klik_database';

$conn = mysqli_connect($serverName, $dBUsername, $dBPassword, $dBName);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
```

### 5. Deploy
```bash
vercel --prod
```

## Important Considerations

### Database Connection
- **You cannot use `localhost`** for database connections on Vercel
- Use a cloud database service like:
  - PlanetScale (MySQL)
  - AWS RDS
  - Google Cloud SQL
  - Railway
  - Supabase

### File Uploads
- The `uploads/` directory won't persist between deployments
- Consider using:
  - AWS S3
  - Cloudinary
  - Vercel Blob Storage

### Sessions
- File-based sessions won't work reliably
- Consider using:
  - Redis (for session storage)
  - Database sessions
  - JWT tokens

### PHPMailer
- Email sending from serverless functions may have limitations
- Consider using:
  - SendGrid
  - Mailgun
  - AWS SES
  - Resend

## Understanding the Concepts

### Why This Error Exists

Vercel's `DEPLOYMENT_NOT_FOUND` error protects you by:
1. **Preventing broken deployments**: It stops you from accessing non-existent or misconfigured deployments
2. **Security**: Ensures you can't accidentally access other projects' deployments
3. **Clarity**: Makes it clear when configuration is missing or incorrect

### The Correct Mental Model

**Traditional Hosting:**
```
Request → Web Server (Apache/Nginx) → PHP Interpreter → File System → Response
```

**Vercel Serverless:**
```
Request → Vercel Router → vercel.json → Serverless Function → PHP Runtime → Response
```

Key differences:
- **No persistent file system**: Each function invocation is isolated
- **Explicit routing**: You must define how URLs map to files
- **Stateless**: Each request is independent (no shared memory between requests)
- **Cold starts**: First request may be slower as the function initializes

### How This Fits Into Vercel's Design

Vercel is built for:
- **JAMstack applications**: Static sites with API routes
- **Serverless functions**: Stateless, scalable compute
- **Edge computing**: Fast global distribution

PHP on Vercel works through:
- **@vercel/php**: A runtime adapter that wraps PHP in a serverless function
- **Build system**: Compiles your PHP into deployable functions
- **Routing layer**: Maps HTTP requests to the correct function

## Warning Signs to Watch For

### Code Smells That Indicate Deployment Issues:

1. **Hardcoded localhost references**
   ```php
   // ❌ Bad
   $conn = mysqli_connect('localhost', 'root', '', 'db');
   
   // ✅ Good
   $conn = mysqli_connect(
       getenv('DB_HOST'),
       getenv('DB_USER'),
       getenv('DB_PASSWORD'),
       getenv('DB_NAME')
   );
   ```

2. **Relative file paths that assume document root**
   ```php
   // ❌ May fail on Vercel
   include 'includes/file.php';
   
   // ✅ Better
   include __DIR__ . '/includes/file.php';
   ```

3. **File system writes to project directory**
   ```php
   // ❌ Won't persist on Vercel
   file_put_contents('uploads/file.jpg', $data);
   
   // ✅ Use cloud storage
   $s3->putObject(['Bucket' => 'my-bucket', 'Key' => 'file.jpg', 'Body' => $data]);
   ```

4. **Session storage in files**
   ```php
   // ❌ May not work reliably
   session_save_path('/tmp');
   
   // ✅ Use database or Redis
   // Configure in vercel.json or use external service
   ```

### Similar Mistakes to Avoid:

1. **Assuming persistent storage**: Files written during one request won't exist in the next
2. **Using localhost URLs**: Always use environment variables for external services
3. **Ignoring build output**: Check Vercel build logs for errors
4. **Not testing locally**: Use `vercel dev` to test before deploying

## Alternative Approaches

### Option 1: Traditional Hosting (Current Setup)
**Pros:**
- No code changes needed
- Familiar environment
- Full file system access
- Easier database connections

**Cons:**
- Requires server management
- Less scalable
- Higher costs for traffic spikes
- Manual deployment process

**Best for:** Projects that need file system access, complex server configurations

### Option 2: Vercel with Adaptations (This Solution)
**Pros:**
- Automatic scaling
- Global CDN
- Easy deployments
- Free tier available
- Git integration

**Cons:**
- Requires code modifications
- Database must be external
- File uploads need cloud storage
- Cold starts possible

**Best for:** Modern web apps, JAMstack projects, API-heavy applications

### Option 3: Docker + Cloud Platform
**Pros:**
- Full control over environment
- Can use any PHP version
- Works with existing code

**Cons:**
- More complex setup
- Higher costs
- Requires container management

**Best for:** Complex applications, microservices

### Option 4: Platform-as-a-Service (PaaS)
Examples: Heroku, Railway, Fly.io

**Pros:**
- Easy deployment
- Managed infrastructure
- Good for PHP apps

**Cons:**
- Platform-specific requirements
- May have limitations

**Best for:** Quick deployments, prototyping

## Testing Your Deployment

### Local Testing
```bash
# Test with Vercel CLI
vercel dev

# This simulates the Vercel environment locally
```

### Check Deployment Status
```bash
# List deployments
vercel ls

# View deployment logs
vercel logs [deployment-url]
```

### Common Issues and Solutions

1. **"Function not found"**
   - Check `vercel.json` routing rules
   - Ensure `api/index.php` exists

2. **"Database connection failed"**
   - Verify environment variables are set
   - Check database allows external connections
   - Ensure database host is not `localhost`

3. **"Include file not found"**
   - Use absolute paths with `__DIR__`
   - Check file paths in `api/index.php`

4. **"Session not working"**
   - Implement database sessions
   - Or use Redis for session storage

## Next Steps

1. ✅ Review the created configuration files
2. ✅ Set up a cloud database
3. ✅ Update `dbh.inc.php` to use environment variables
4. ✅ Test locally with `vercel dev`
5. ✅ Deploy to Vercel
6. ⚠️ Configure file uploads to use cloud storage
7. ⚠️ Set up proper session management
8. ⚠️ Configure email sending service

## Resources

- [Vercel PHP Documentation](https://vercel.com/docs/concepts/functions/serverless-functions/runtimes/php)
- [Vercel Configuration Reference](https://vercel.com/docs/concepts/projects/project-configuration)
- [Vercel Error Reference](https://vercel.com/docs/errors)

