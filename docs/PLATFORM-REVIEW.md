# NPIUB ওয়েব প্ল্যাটফর্ম | ডিজাইন ও সিস্টেম অডিট

আগের রিপোর ভিত্তি `d41362ca506def7962443bba524c85e388964f77`। অডিটের একক হলো ব্যবহারকারীর কাজ এবং তার সঙ্গে যুক্ত route, template, CMS field ও প্রকাশনার শর্ত। একই টেমপ্লেট দিয়ে প্রকাশিত প্রতিটি ব্যক্তির তথ্য বা প্রতিটি বিভাগীয় রেকর্ডের যথার্থতা বিশ্ববিদ্যালয়ের সংশ্লিষ্ট অফিসকে যাচাই করতে হবে।

## প্রধান পরিবর্তন

| শিক্ষার্থী বা সম্পাদকের সমস্যা | বাস্তবায়ন | কোথায় দেখা যাবে |
|---|---|---|
| হোমপেজ থেকে বিষয় বেছে নেওয়ার শুরুটি অস্পষ্ট | বিশ্ববিদ্যালয়ের পরিচয়, CMS media ও ভর্তির প্রধান গন্তব্যকে একই editorial masthead-এ আনা হয়েছে | হোমপেজ, public layout ও university.css |
| ডিগ্রি ও বিভাগের সম্পর্ক জানতে অনেক পেজ খুলতে হয় | অনুসন্ধান ও filter-এর ফলাফলে level ও department একসঙ্গে থাকে। সরাসরি programme detail খোলা যায় | /academics |
| একটি ডিগ্রির জন্য HSC ও diploma entry-তে একই credit বা duration দেখানোর ঝুঁকি | CMS-এ entry pathway অনুযায়ী তথ্য, programme detail-এ তুলনামূলক টেবিল | ProgramForm, programme detail |
| ফি কোন intake-এর জন্য তা বোঝা কঠিন | বিভাগে intake label যোগ করা হয়েছে। পুরোনো ডেটায় এটি খালি থাকতে পারে। সম্পাদককে অনুমোদিত intake বসাতে হবে | DepartmentForm, /tuition-fees |
| মেয়াদ শেষ হওয়ার পরও ঘোষণা অগ্রাধিকার পেতে পারে | pin-এর শেষ তারিখ, তালিকায় ordering ও detail badge একই প্রকাশনা নিয়ম ব্যবহার করে | NoticeForm, /notices |
| enquiry-কে চূড়ান্ত আবেদন মনে হওয়ার সম্ভাবনা | আবেদন ও যোগাযোগের কাজ আলাদা লেবেলে দেখানো হয়েছে। degree listing এবং intake status-এর ভাষাও পৃথক | /admissions, programme detail |
| sample download অথবা ফাইলবিহীন link শিক্ষার্থীকে বিভ্রান্ত করে | sample title বাদ ও attachment-dependent action | /downloads |
| আগে প্রকাশিত তথ্য খুঁজতে একাধিক navigation প্রয়োজন | programme search, person routes ও sitemap-এর কভারেজ বাড়ানো হয়েছে | /search, /sitemap.xml |
| দীর্ঘ তালিকা ও প্রকাশনা পড়ার সময় প্রাসঙ্গিক বিষয় হারিয়ে যায় | ক্যালেন্ডারে term navigation, article header-এ আগে সারসংক্ষেপ, print stylesheet | /academic-calendar, news ও research detail |

## পেজ অনুযায়ী ডিজাইন ও যাচাইয়ের মানদণ্ড

| পেজ পরিবার | পাঠকের প্রধান কাজ | গ্রহণযোগ্যতার শর্ত |
|---|---|---|
| Home | পরিচয়, একটি বিষয় বা ভর্তির গন্তব্য বাছাই | ছোট পর্দায় CTA পাঠযোগ্য এবং ছবি ছাড়াও প্রধান কাজগুলো পাওয়া যায় |
| Academics, faculty overview, department | faculty → department → programme অনুসরণ | ফলাফলের নাম ও বিভাগ দৃশ্যমান, filter URL শেয়ারযোগ্য |
| Programme detail | entry route, credits, duration, যোগ্যতা ও আবেদন বোঝা | বিভিন্ন pathway থাকলে প্রতিটিতে স্বতন্ত্র মান |
| Admissions, undergraduate, graduate, financial aid | সঠিক level, শর্ত ও সহায়তা খোঁজা | enquiry ও admission application আলাদা |
| Tuition fees | প্রযোজ্য intake এবং fee structure যাচাই | fee schedule প্রকাশের আগে registrar অনুমোদন |
| Academic calendar | term খুঁজে তারিখ পড়া | term anchor ও print-এ পাঠযোগ্য তালিকা |
| Faculty, deans, administration, person profile | ব্যক্তি, দায়িত্ব ও অফিস খোঁজা | profile URL, পদবি, যোগাযোগ ও ছবি অফিস যাচাই করবে |
| Notices ও notice detail | বর্তমান বিজ্ঞপ্তি ও সংশ্লিষ্ট ফাইল খোঁজা | তারিখ, pin expiry ও attachment সামঞ্জস্যপূর্ণ |
| News ও detail | সংবাদ ও তার প্রকাশকাল পড়া | ছবির আগে শিরোনাম ও সারাংশ |
| Events ও detail | সময়, স্থান ও registration খোঁজা | event শেষ হলে registration action না দেখানো |
| Research ও detail | কাজের বিষয়, বিবরণ ও সংশ্লিষ্ট ব্যক্তিকে চেনা | title, summary ও body-এর পাঠক্রম সুস্পষ্ট |
| Alumni ও profile | প্রাক্তন শিক্ষার্থীর পরিচয় পড়া | পরিচয় ও প্রকাশের সম্মতি সংশ্লিষ্ট অফিস যাচাই করবে |
| Gallery ও album | বিভাগ বা ঘটনার ছবি দেখা | campus asset, caption ও ব্যবহারের অধিকার যাচাই |
| Downloads | category দিয়ে ফর্ম বা নথি খোঁজা | প্রকাশিত attachment ও বৈধ download |
| CMS pages | about, governance, offices ও policies পড়া | heading ও child-page navigation, পুরোনো permalink কার্যকর |
| Contact ও search | প্রশ্ন পাঠানো বা প্রাসঙ্গিক গন্তব্য খোঁজা | validation, ফলাফলহীন অবস্থায় ফিরে অনুসন্ধান |
| Admin ও external portal | বিভাগভিত্তিক সম্পাদনা, আলাদা সিস্টেমে আবেদন | CMS role পরীক্ষা, বাস্তব portal-এ সম্পূর্ণ আবেদন বিশ্ববিদ্যালয়ের পরীক্ষক যাচাই করবেন |

## প্রযুক্তি ও পরিচালনা

Laravel 12, Blade ও Vite রাখা হয়েছে। directory, calendar, programme এবং admission তথ্য একই relational model-এ ব্যবহৃত হয়। সার্ভারে HTML render করায় public পেজ সরাসরি লিংকে খোলে, বিদ্যমান CMS ও URL বজায় রেখে তথ্য প্রকাশ করা যায়। Livewire অনুসন্ধান এবং Filament 4 প্রশাসনিক সম্পাদনা সামলায়। নতুন frontend service যোগ করলে একই প্রকাশনা ও visibility rules দ্বিতীয় জায়গায় সমন্বয় করতে হতো। বর্তমান চাহিদায় আলাদা service চালানোর সেই ব্যয় সমর্থন করার মতো পৃথক client বা release cycle চিহ্নিত হয়নি।

CMS-এ বিভাগ ও programme, term, personnel ও governance, media, notice, publication, menu, inquiry, message, user এবং activity আলাদা resource। মাইগ্রেশন programme entry_routes, department fee_intake এবং notice pin_until যুক্ত করে। তিনটি field-ই nullable, তাই পুরোনো রেকর্ড সম্পাদনার আগেও খোলা যায়। প্রথম owner তৈরিতে ব্যক্তিগতভাবে সরবরাহ করা password লাগে। রিভিউ ডেটাবেসে SQLite ব্যবহার হয়। প্রকৃত hosting-এর PHP extension, database engine, mail, media storage ও queue আলাদাভাবে যাচাই করতে হবে।

## প্রকাশের আগে বাস্তব তথ্য দিয়ে গ্রহণযোগ্যতা পরীক্ষা

1. আলাদা rehearsal environment-এ অনুমোদিত database ও media-এর পুনরুদ্ধারযোগ্য কপি নিন। migrations চালিয়ে আগের ও পরের faculty, department, programme, personnel, notice ও attachment সংখ্যা মিলিয়ে দেখুন।
2. বিভাগের সম্পাদক নিজ বিভাগের একটি draft পরিবর্তন করবেন। অন্য বিভাগের রেকর্ড, প্রশাসনিক user ও প্রকাশনার permission প্রত্যাশামতো সীমিত কি না পরীক্ষা করুন। owner, editor এবং visitor দিয়ে আলাদা session ব্যবহার করুন।
3. ভর্তি অফিস প্রতিটি degree-র intake, pathway, সময়কাল, credit, fee ও waiver অনুমোদন করবে। demo profile, contact ও branded placeholder সরিয়ে অনুমোদিত বিশ্ববিদ্যালয়ের ছবি এবং নথি বসাতে হবে।
4. একজন নতুন শিক্ষার্থী ফোনে পছন্দের ডিগ্রি, নিজের entry pathway ও ফি খুঁজবেন। একজন অভিভাবক যোগাযোগের তথ্য বের করবেন। একজন বর্তমান শিক্ষার্থী নির্দিষ্ট term-এর notice ও calendar খুঁজবেন। কোথায় আটকে যান, সময় ও ভুল গন্তব্য লিখে পুনরায় পরীক্ষা করুন।
5. বাস্তব আবেদন portal handoff, inquiry delivery, outgoing mail ও queue পরীক্ষা করুন। keyboard navigation, 200% zoom, screen reader, বাংলা নাম এবং কম গতির সংযোগেও একই কাজ সম্পন্ন করা যায় কি না দেখুন।
6. অনুমোদিত release-এর আগে database snapshot, media backup, আগের application build ও restore rehearsal রাখুন। প্রথমে rehearsal host-এ traffic, error log, form delivery ও search indexing দেখুন। প্রকাশের তারিখ ও rollback-এর দায়িত্ব বিশ্ববিদ্যালয় নির্ধারণ করবে।

GitHub Actions-এর design review মোবাইল ও ডেস্কটপের প্রথম viewport এবং seeded sitemap-এর HTTP ফলাফল সংরক্ষণ করে। এটি নমুনা কনটেন্টের ওপর repeatable check। বাস্তব ব্যবহারকারীর পরীক্ষা, প্রতিষ্ঠানের তথ্যের accuracy, assistive technology যাচাই ও production performance-এর ফল আলাদাভাবে নথিভুক্ত করতে হবে।
