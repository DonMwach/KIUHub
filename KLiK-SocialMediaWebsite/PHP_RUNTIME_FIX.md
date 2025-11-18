# Fix: @vercel/php Package Not Found

## The Problem

Vercel was showing an error: **"Cannot find the @vercel/php package"**

## Root Cause

### What Was Wrong

The original `vercel.json` used:
```json
{
  "builds": [
    {
      "src": "api/index.php",
      "use": "@vercel/php"  // ❌ This package doesn't exist
    }
  ]
}
```

### Why It Failed

1. **Wrong Package Name**: `@vercel/php` is not a valid Vercel package
2. **Outdated Syntax**: The `builds` array with `use` property is the old Vercel v1 syntax
3. **Missing Runtime Specification**: Vercel needs explicit runtime specification for PHP

### What Vercel Actually Uses

Vercel uses the community-maintained `vercel-php` runtime, which must be specified in the `functions` configuration (Vercel v2 syntax).

## The Fix

### Updated `vercel.json`

```json
{
  "functions": {
    "api/index.php": {
      "runtime": "vercel-php@0.7.4"  // ✅ Correct runtime
    }
  },
  "routes": [
    {
      "src": "/(.*\\.(css|js|png|jpg|jpeg|gif|ico|svg|woff|woff2|ttf|eot))",
      "dest": "/$1"
    },
    {
      "src": "/(.*)",
      "dest": "/api/index.php"
    }
  ]
}
```

### Key Changes

1. **Replaced `builds` with `functions`**: Uses Vercel v2 configuration syntax
2. **Changed `use` to `runtime`**: Specifies the PHP runtime explicitly
3. **Used `vercel-php@0.7.4`**: The actual runtime package name
4. **Simplified routing**: Removed PHP files from static asset routing (they're handled by the function)

## Understanding the Concept

### Vercel Runtime System

Vercel doesn't have a built-in `@vercel/php` package. Instead:

1. **Community Runtimes**: PHP support comes from community-maintained runtimes
2. **Runtime Specification**: You must explicitly tell Vercel which runtime to use
3. **Function-Based**: Each PHP file becomes a serverless function

### How It Works

```
Request → Vercel Router → vercel.json (functions config) → vercel-php runtime → Your PHP code
```

The `vercel-php` runtime:
- Is automatically downloaded by Vercel when you specify it
- Wraps your PHP code in a serverless function
- Handles PHP execution in Vercel's serverless environment

### Version Numbers

- `vercel-php@0.7.4` - Current stable version
- `vercel-php@0.3.1` - Older version (still works)
- Always check [vercel-php GitHub](https://github.com/vercel-community/php) for latest version

## Why This Error Exists

Vercel's error system protects you by:
1. **Preventing Broken Deployments**: Stops deployment if runtime can't be found
2. **Clear Error Messages**: Tells you exactly what's missing
3. **Version Control**: Ensures you're using a compatible runtime version

## Warning Signs

### Code Smells That Indicate Runtime Issues

1. **Using `@vercel/php` or `@vercel/node-php`**
   ```json
   // ❌ Wrong
   "use": "@vercel/php"
   
   // ✅ Correct
   "runtime": "vercel-php@0.7.4"
   ```

2. **Using old `builds` syntax**
   ```json
   // ❌ Old Vercel v1 syntax
   {
     "builds": [...]
   }
   
   // ✅ New Vercel v2 syntax
   {
     "functions": {...}
   }
   ```

3. **Missing version in runtime**
   ```json
   // ❌ May break if version changes
   "runtime": "vercel-php"
   
   // ✅ Pinned version is safer
   "runtime": "vercel-php@0.7.4"
   ```

### Similar Mistakes

1. **Assuming built-in PHP support**: Vercel doesn't have native PHP - it uses community runtimes
2. **Not specifying runtime**: Vercel needs explicit runtime specification
3. **Using wrong syntax**: Mixing v1 and v2 configuration syntax

## Alternative Approaches

### Option 1: Use Latest Runtime Version
```json
{
  "functions": {
    "api/index.php": {
      "runtime": "vercel-php@latest"  // Auto-updates (risky)
    }
  }
}
```
**Pros**: Always gets latest features  
**Cons**: May break if runtime has breaking changes

### Option 2: Pin Specific Version (Recommended)
```json
{
  "functions": {
    "api/index.php": {
      "runtime": "vercel-php@0.7.4"  // Stable, tested
    }
  }
}
```
**Pros**: Predictable, stable  
**Cons**: May miss new features

### Option 3: Multiple PHP Functions
```json
{
  "functions": {
    "api/*.php": {
      "runtime": "vercel-php@0.7.4"
    }
  }
}
```
**Pros**: Handles multiple PHP files  
**Cons**: May be overkill for single entry point

## Testing the Fix

### 1. Verify Configuration
```bash
# Check vercel.json syntax
cat vercel.json | jq .
```

### 2. Test Locally
```bash
vercel dev
# Should start without runtime errors
```

### 3. Deploy
```bash
vercel --prod
# Should build successfully
```

### 4. Check Build Logs
In Vercel dashboard, verify:
- ✅ Build completes successfully
- ✅ Runtime is downloaded: "Installing vercel-php@0.7.4"
- ✅ No "package not found" errors

## Troubleshooting

### If Still Getting Errors

1. **Check Vercel CLI Version**
   ```bash
   vercel --version
   # Should be 28.0.0 or higher
   ```

2. **Clear Vercel Cache**
   ```bash
   vercel --force
   ```

3. **Verify Runtime Availability**
   - Check [vercel-php releases](https://github.com/vercel-community/php/releases)
   - Ensure version exists

4. **Check Build Logs**
   - Go to Vercel Dashboard → Your Project → Deployments
   - Click on failed deployment → View Build Logs
   - Look for runtime installation messages

## Resources

- [vercel-php GitHub](https://github.com/vercel-community/php)
- [Vercel Functions Documentation](https://vercel.com/docs/concepts/functions/serverless-functions)
- [Vercel Configuration Reference](https://vercel.com/docs/concepts/projects/project-configuration)

## Summary

✅ **Fixed**: Changed from `@vercel/php` to `vercel-php@0.7.4`  
✅ **Updated**: Switched from `builds` to `functions` syntax  
✅ **Simplified**: Removed unnecessary configuration  
✅ **Created**: `package.json` for Node.js context (Vercel requires it)

The deployment should now work correctly!

