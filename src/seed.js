const bcrypt = require('bcryptjs');

let seededOnce = false;

async function ensureSeeded(db) {
  if (seededOnce) return;

  const adminCount = await db.collection('admin_users').countDocuments();
  if (adminCount === 0) {
    const hash = await bcrypt.hash('password', 10);
    await db.collection('admin_users').insertOne({
      username: 'admin',
      password_hash: hash,
      full_name: 'Wedding Administrator',
      created_at: new Date(),
    });
  }

  const settingsCount = await db.collection('settings').countDocuments();
  if (settingsCount === 0) {
    const defaults = {
      site_lang: 'en',
      bride_name: 'Zara Rahman',
      groom_name: 'Ayaan Chowdhury',
      bride_name_bn: 'জারা রহমান',
      groom_name_bn: 'আয়ান চৌধুরী',
      wedding_date: '2026-12-25 18:30:00',
      wedding_date_display: 'December 25, 2026',
      wedding_date_display_bn: '২৫ ডিসেম্বর, ২০২৬',
      hero_subtitle: 'Together with their families, invite you to celebrate their royal union',
      hero_subtitle_bn: 'পরিবারের সকলের পক্ষ থেকে আমাদের শুভ বিবাহ অনুষ্ঠানে আপনাকে সাদর আমন্ত্রণ',
      save_the_date_label: 'Save the Date',
      save_the_date_label_bn: 'শুভ বিবাহের দিনটি মনে রাখুন',
      invitation_title: 'A Royal Invitation',
      invitation_title_bn: 'আন্তরিক আমন্ত্রণপত্র',
      invitation_message:
        'Dear {guest_name},\n\nWith the blessings of the Almighty and our beloved elders, we joyfully invite you to grace the auspicious occasion of our wedding celebrations. Your presence, warmth, and prayers will make our special day truly unforgettable.\n\nWe eagerly look forward to celebrating with you!',
      invitation_message_bn:
        'প্রিয় {guest_name},\n\nসৃষ্টিকর্তার অশেষ কৃপায় ও গুরুজনদের আশীর্বাদে আমাদের শুভ বিবাহ অনুষ্ঠানে আপনার সাদর উপস্থিতি কামনা করছি। আপনার দোয়া ও ভালোবাসা আমাদের নতুন জীবনের পথচলাকে আরও সুন্দর ও স্মরণীয় করে তুলবে।\n\nআপনার উপস্থিতির প্রতীক্ষায় রইলাম!',
      footer_thank_you: 'Thank you for being part of our forever. We cannot wait to celebrate with you!',
      footer_thank_you_bn: 'আমাদের জীবনের এই সুন্দর মুহূর্তের সঙ্গী হওয়ার জন্য অসংখ্য ধন্যবাদ।',
      contact_phone_1: '+880 1711-000001',
      contact_phone_2: '+880 1811-000002',
      whatsapp_number: '8801711000001',
      color_maroon: '#6B0F1A',
      color_gold: '#C9A227',
      color_ivory: '#FFF8EC',
      color_blush: '#E8B4B8',
      color_brown: '#3B2A20',
      font_script: 'Great Vibes',
      font_body: 'Cormorant Garamond',
      font_bangla: 'Hind Siliguri',
      bg_music_url: '',
      favicon_url: '',
      og_image_url: '',
      seo_title: 'Ayaan & Zara — Royal Wedding Invitation',
      seo_description: 'You are cordially invited to the royal wedding celebration of Ayaan & Zara.',
      lottie_hero_url: '',
      section_order: JSON.stringify(['hero', 'couple', 'invitation', 'timeline', 'events', 'venues', 'gallery', 'rsvp']),
      section_visibility: JSON.stringify({
        hero: 1, couple: 1, invitation: 1, timeline: 1, events: 1, venues: 1, gallery: 1, rsvp: 1,
      }),
    };
    const docs = Object.entries(defaults).map(([k, v]) => ({ setting_key: k, setting_value: v }));
    await db.collection('settings').insertMany(docs);
  }

  const coupleCount = await db.collection('couple').countDocuments();
  if (coupleCount === 0) {
    await db.collection('couple').insertMany([
      {
        role: 'bride',
        name: 'Zara Rahman',
        name_bn: 'জারা রহমান',
        bio: 'An architect with a passion for classical music, heritage art, and timeless stories. She believes every detail holds a memory.',
        bio_bn: 'স্থাপত্যবিদ্যা ও শাস্ত্রীয় সংগীতের অনুরাগী। ঐতিহ্য ও শিল্পকলার মাঝে জীবনের সৌন্দর্য খুঁজে পান।',
        family_details: 'Daughter of Mr. Tariq Rahman & Mrs. Selina Rahman',
        family_details_bn: 'জনাব তারিক রহমান ও মিসেস সেলিনা রহমানের কন্যা',
        photo_url: '',
      },
      {
        role: 'groom',
        name: 'Ayaan Chowdhury',
        name_bn: 'আয়ান চৌধুরী',
        bio: 'A technology entrepreneur who loves photography, classic literature, and discovering hidden culinary gems around the world.',
        bio_bn: 'প্রযুক্তি উদ্যোক্তা, ভ্রমণ ও ফটোগ্রাফি ভালোবাসেন। সাহিত্যের প্রতি রয়েছে গভীর অনুরাগ।',
        family_details: 'Son of Mr. Mahmud Chowdhury & Mrs. Farhana Chowdhury',
        family_details_bn: 'জনাব মাহমুদ চৌধুরী ও মিসেস ফারহানা চৌধুরীর পুত্র',
        photo_url: '',
      },
    ]);
  }

  const timelineCount = await db.collection('timeline').countDocuments();
  if (timelineCount === 0) {
    await db.collection('timeline').insertMany([
      {
        year_label: '2022',
        title: 'First Met in Dhaka',
        title_bn: 'ঢাকায় প্রথম দেখা',
        description: 'A serendipitous meeting at an art exhibition in Dhanmondi turned a brief conversation into hours of laughter.',
        description_bn: 'ধানমন্ডির এক শিল্প প্রদর্শনীতে আকস্মিক দেখা থেকে শুরু হয় আমাদের সুন্দর গল্প।',
        sort_order: 1,
      },
      {
        year_label: '2023',
        title: 'First Coffee & Long Walks',
        title_bn: 'প্রথম কফি ও দীর্ঘ আলাপ',
        description: 'Over warm cups of spiced chai and endless conversations, we realized how effortlessly our worlds aligned.',
        description_bn: 'এক কাপ চায়ের আড্ডায় আমরা বুঝতে পারলাম আমাদের ভাবনাগুলো কতটা মিলে যায়।',
        sort_order: 2,
      },
      {
        year_label: '2025',
        title: 'The Royal Proposal',
        title_bn: 'আংটি বদল ও প্রস্তাব',
        description: 'Under a canopy of golden fairy lights surrounded by family, Ayaan asked the question that began our forever.',
        description_bn: 'পরিবারের সবার উপস্থিতিতে সোনালী আলোর নিচে শুরু হলো আমাদের নতুন অধ্যায়।',
        sort_order: 3,
      },
      {
        year_label: '2026',
        title: 'Forever Begins',
        title_bn: 'শুভ পরিণয়',
        description: 'With blessings from both families, we are ready to tie the knot and celebrate with everyone we love.',
        description_bn: 'উভয় পরিবারের আশীর্বাদে আমরা একসাথে নতুন জীবন শুরু করতে যাচ্ছি।',
        sort_order: 4,
      },
    ]);
  }

  const eventsCount = await db.collection('events').countDocuments();
  if (eventsCount === 0) {
    await db.collection('events').insertMany([
      {
        title: 'Gaye Holud',
        title_bn: 'গায়ে হলুদ',
        event_date: 'December 23, 2026',
        event_time: '4:00 PM — 10:00 PM',
        dress_code: 'Marigold Yellow & Emerald Green',
        dress_code_bn: 'হলুদ ও সবুজ ঐতিহ্যবাহী পোশাক',
        description: 'An evening of vibrant marigolds, traditional folk melodies, turmeric blessings, and joyful dances.',
        description_bn: 'গানের সুর, ফুলের সাজ ও আনন্দঘন পরিবেশে গায়ে হলুদের সন্ধ্যা।',
        sort_order: 1,
      },
      {
        title: 'Wedding Ceremony (Nikah)',
        title_bn: 'শুভ বিবাহ (আকদ ও কাবিন)',
        event_date: 'December 25, 2026',
        event_time: '6:30 PM — 11:00 PM',
        dress_code: 'Royal Maroon, Gold & Ivory',
        dress_code_bn: 'মেরুন, সোনালী ও আইভরি রাজকীয় পোশাক',
        description: 'The sacred union amidst floral chandeliers, prayers, and a grand royal feast.',
        description_bn: 'গুরুজনদের দোয়া ও ঐতিহ্যবাহী রাজকীয় আয়োজনে শুভ বিবাহ।',
        sort_order: 2,
      },
      {
        title: 'Grand Reception (Walima)',
        title_bn: 'বৌভাত ও সংবর্ধনা',
        event_date: 'December 27, 2026',
        event_time: '7:00 PM — 11:30 PM',
        dress_code: 'Pastel Blush & Antique Gold',
        dress_code_bn: 'প্যাস্টেল ব্লাশ ও সোনালী পোশাক',
        description: 'A glittering evening celebrating the newlyweds with music, portraits, and fine dining.',
        description_bn: 'নবদম্পতিকে শুভেচ্ছা জানাতে এক জাঁকজমকপূর্ণ সংবর্ধনা সন্ধ্যা।',
        sort_order: 3,
      },
    ]);
  }

  const venuesCount = await db.collection('venues').countDocuments();
  if (venuesCount === 0) {
    await db.collection('venues').insertMany([
      {
        venue_key: 'venue_1',
        name: 'Royal Heritage Palace, Dhaka',
        name_bn: 'রয়েল হেরিটেজ প্যালেস, ঢাকা',
        address: 'Plot 45, Gulshan Avenue, Dhaka 1212, Bangladesh',
        address_bn: 'প্লট ৪৫, গুলশান এভিনিউ, ঢাকা ১২১২',
        event_datetime: 'December 25, 2026 • 6:30 PM',
        description: 'Grand Mughal-inspired banquet hall featuring crystal chandeliers and lush courtyard gardens for the Wedding Ceremony.',
        description_bn: 'বিবাহ অনুষ্ঠানের জন্য সুসজ্জিত রাজকীয় হল ও বাগানবাড়ি।',
        image_url: '',
        map_embed_url: '',
        latitude: '23.7925',
        longitude: '90.4078',
      },
      {
        venue_key: 'venue_2',
        name: 'Pearl Regency Ballroom, Chattogram',
        name_bn: 'পার্ল রিজেন্সি বলরুম, চট্টগ্রাম',
        address: '18 Zakir Hossain Road, Nasirabad, Chattogram 4000',
        address_bn: '১৮ জাকির হোসেন রোড, নাসিরাবাদ, চট্টগ্রাম',
        event_datetime: 'December 27, 2026 • 7:00 PM',
        description: 'An opulent chandelier ballroom hosting the Grand Reception & Walima dinner.',
        description_bn: 'বৌভাত ও সংবর্ধনা অনুষ্ঠানের জন্য অভিজাত বলরুম।',
        image_url: '',
        map_embed_url: '',
        latitude: '22.3569',
        longitude: '91.7832',
      },
    ]);
  }

  const guestsCount = await db.collection('guests').countDocuments();
  if (guestsCount === 0) {
    await db.collection('guests').insertMany([
      {
        name: 'Rahim Uncle & Family',
        phone: '+8801711111111',
        relation: 'Bride Family',
        assigned_venue: 'venue_1',
        unique_token: 'rahim-uncle-7a9x2k',
        max_guests: 4,
        created_at: new Date(),
      },
      {
        name: 'Karim Chowdhury & Family',
        phone: '+8801822222222',
        relation: 'Groom Family',
        assigned_venue: 'venue_2',
        unique_token: 'karim-fam-4m8p1q',
        max_guests: 3,
        created_at: new Date(),
      },
      {
        name: 'Nadia & Tariq',
        phone: '+8801933333333',
        relation: 'University Friends',
        assigned_venue: 'both',
        unique_token: 'nadia-tariq-9z2w5v',
        max_guests: 2,
        created_at: new Date(),
      },
    ]);
  }

  const galleryCount = await db.collection('gallery').countDocuments();
  if (galleryCount === 0) {
    await db.collection('gallery').insertMany([
      {
        image_url: 'https://images.unsplash.com/photo-1583939003579-730e3918a45a?auto=format&fit=crop&w=800&q=80',
        caption: 'Royal Engagement Portrait',
        sort_order: 1,
        created_at: new Date(),
      },
      {
        image_url: 'https://images.unsplash.com/photo-1519741497674-611481863552?auto=format&fit=crop&w=800&q=80',
        caption: 'Golden Hour Promise',
        sort_order: 2,
        created_at: new Date(),
      },
      {
        image_url: 'https://images.unsplash.com/photo-1511285560929-80b456fea0bc?auto=format&fit=crop&w=800&q=80',
        caption: 'Timeless Celebration',
        sort_order: 3,
        created_at: new Date(),
      },
      {
        image_url: 'https://images.unsplash.com/photo-1520854221256-17451cc331bf?auto=format&fit=crop&w=800&q=80',
        caption: 'Together Forever',
        sort_order: 4,
        created_at: new Date(),
      },
    ]);
  }

  seededOnce = true;
}

module.exports = { ensureSeeded };
