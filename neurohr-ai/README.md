# NeuroHR AI 0.1.0

WordPress plugin for Ask AI in NeuroHR Knowledge Hub. Requires PHP 7.4+, WordPress 6.0+, NeuroHR Knowledge Hub and NeuroHR Members. The Hub search hook displays the button beside Search. Existing Hub versions with the standard search box also support the button through a JavaScript fallback. The shortcode `[neurohr_ask_ai]` is also available.

## Installation

1. Ensure NeuroHR Knowledge Hub and NeuroHR Members are active. Upload and activate NeuroHR AI. The accompanying Hub hook is optional for the standard search box.
2. Open **NeuroHR AI** in WordPress admin. Enter the Voyage and Anthropic API keys and confirm the model IDs. Alternatively define `NEUROHR_VOYAGE_API_KEY` and `NEUROHR_ANTHROPIC_API_KEY` in wp-config.php. Constants take precedence over saved keys.
3. Select the content types and optionally resource types or news categories. No selected terms means all terms in that group. The default includes Hub resources and WordPress posts. Confirm that the selected posts are intended for indexing.
4. Review Ask access for each membership level. The defaults enable Pro with 20 questions per day and Corporate and Consulting with 30. Other levels default to disabled. A new level appears automatically.
5. Save settings, select **Test API connections**, then **Rebuild index**. WordPress cron processes the index. The page shows processed posts, sections and errors. Restart the rebuild to retry errors. Changing the embedding model or content selection requires a rebuild.

## Access and processing

Hub resources use the existing `NH_Access::can_view` check at query time. Other selected post types are available only if explicitly selected under public types and publicly viewable in WordPress. For other access restrictions, remove the type from public types or integrate the `nhai_index_allowed` filter. Do not mark protected content as public.

Published content is split at H2 headings and into overlapping Unicode character sections. Voyage receives section text to create embeddings. Questions are masked for common email addresses and long numbers before transmission. Claude receives the question and up to eight accessible source excerpts. Locked resources contribute only a count and upgrade link. Source links return to the original posts. Names and other personal details may still be identifiable, so users should avoid entering them.

The plugin stores embeddings and daily counts in WordPress. Daily limits use the WordPress site timezone and are per user. Failed provider requests release the reserved count. The plugin does not retain question and answer transcripts in 0.1. API keys saved in settings reside in the WordPress options database. Use the wp-config.php constants if preferred.

## Scope and limitations

This version covers single question Ask, indexing, membership limits and source links. Case Advice, conversation history, the floating button, feedback, analytics and the phone Search switch are planned for later versions. API calls incur provider charges. Indexing depends on WP-Cron and outbound HTTPS access. A real WordPress installation with valid keys is required to verify provider responses and membership behaviour.
