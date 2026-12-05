# ড্যাশবোর্ড থেকে ডাটা এডিট (WP Admin → Destinations)

| কাজ | কোথায় |
|---|---|
| নতুন দেশ বা রিজিয়ন | Destinations → Add destination: নাম, Type, কোড, নেটওয়ার্ক, বর্ণনা, দাম (USD), Featured image → Publish |
| দাম বদলানো | সেই দেশ খুলে দাম লিখে Update। খালি রাখলে ওই প্ল্যান বিক্রি হবে না |
| Unlimited প্ল্যান | সেই দেশে "Add unlimited plan": দিন ও দাম |
| "Popular Countries" ও ক্রম | Popular টিক; Order-এ ছোট সংখ্যা আগে দেখায় |
| GB, দিন, ফিল্টার ক্যাটাগরি | Plans, currencies & links → Data plans (Category = ফিল্টার বাটন) |
| কারেন্সি ও রেট | একই পেজ → Currencies (রেট = ১ ডলারে কত) |
| সোশ্যাল লিংক | একই পেজ; খালি রাখলে আইকন থাকবে না |

- সেভ করলে WooCommerce প্রোডাক্ট নিজে তৈরি বা আপডেট হয়, তাই দেখানো দাম আর কাটা দাম একই থাকে। প্রোডাক্টের দাম Products থেকে বদলাবেন না, পরের সেভে মুছে যাবে।
- বাদ দেওয়া প্ল্যানের প্রোডাক্ট Draft হয়, মুছে যায় না।
- নতুন কারেন্সি যোগ করার আগে Stripe ও PayPal সেটা নেয় কিনা দেখে নিন।
- পতাকা শুধু থিমের `assets/flags/`-এ থাকা কোডের জন্য দেখায়।

## এখনো ড্যাশবোর্ডে আসেনি
হেডার মেনু ও ফুটার লিংক, QuickComplete প্ল্যানের দাম, হোম পেজের "From" দাম, ফোন কম্প্যাটিবিলিটির তালিকা। (পেজের লেখা Divi দিয়ে আগের মতোই এডিট হয়।)

## লাইভে তোলা (ডেভেলপারের জন্য)
**৫ ডিসেম্বর ২০২৬-এ লাইভে তোলা ও ইমপোর্ট করা হয়েছে।** নিচের ধাপ অন্য সাইট বা আবার তুলতে হলে।

1. নতুন ব্যাকআপ নিন।
2. থিমে আপলোড (সাইট ইউজারের মালিকানায়): `inc/catalog.php` আগে, তারপর `functions.php`, `header.php`, `footer.php`, `app.js`, `assets/dest.js`, `data/destinations.json`।
3. WP Admin → Destinations → Plans, currencies & links → **Import current destinations** (একবারই)। ইমপোর্টের আগে সাইট ফাইল থেকেই চলে।
4. LiteSpeed ক্যাশ purge করে Destinations, কার্ট, কারেন্সি পরীক্ষা করুন।

পরীক্ষা (শুধু লোকাল কপিতে): `wp eval-file tests/catalog-check.php`
