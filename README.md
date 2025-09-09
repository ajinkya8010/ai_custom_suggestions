# AI Custom Suggestions - SEO Description Plugin

## Overview
This module provides a custom **AI Content Suggestions plugin** for Drupal.  
It generates an **SEO-friendly meta description (under 160 characters)** by analyzing the entire page content.  
Built on top of the existing `ai_content_suggestions` framework.

## Features
- Automatically analyzes all relevant text fields of a page.
- Generates a concise, keyword-rich SEO meta description.
- Uses LLMs (e.g., Gemini, OpenAI, etc.) through the AI module provider.
- Default prompt is included (no need to configure manually, unless you want to customize).

## Installation
1. Copy the module folder `ai_custom_suggestions` into your Drupal `web/modules/custom/` directory.
2. Enable the module:
   ```bash
   drush en ai_custom_suggestions -y
   drush cr
   ```

## Usage
1. Go to a content edit form (e.g., node edit page).
2. Scroll down to the **AI Content Suggestions** section.
3. Enable **Suggest SEO Description**.
4. Click **Suggest SEO Description** to generate the meta description.

## Example Output
For a page about *Deep Learning*:
```
Deep Learning: AI powered by neural networks. Learn about classification, regression, and representation learning.
```

