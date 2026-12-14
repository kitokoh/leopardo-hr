/* Personal drafts stay in this browser. GitHub receives them only after the
 * visitor opens and submits the public issue form; no token or backend. */
(() => {
  'use strict';
  const text = {
    fr: ['Donner mon avis', 'Note sur 5', 'Choisir une note', 'Commentaire', 'Enregistrer sur cet appareil', 'Brouillon enregistré sur cet appareil.', 'Ouvrir sur GitHub', 'Brouillon privé sur cet appareil. Si vous soumettez cet avis sur GitHub, il sera public et associé à votre compte. Ne partagez pas de données confidentielles.', 'Le navigateur ne peut pas enregistrer le brouillon.', 'Saisie en cours, pas encore enregistrée.', 'Brouillon retrouvé sur cet appareil.', 'Avis vidéo', 'Avis public sur GitHub (connexion requise)', 'Voir les avis publics'],
    en: ['Review this video', 'Rating out of 5', 'Choose a rating', 'Comment', 'Save on this device', 'Draft saved on this device.', 'Open on GitHub', 'Private draft on this device. If you submit this review on GitHub, it will be public and linked to your account. Do not share confidential information.', 'Your browser could not save the draft.', 'Changes not yet saved.', 'Draft restored from this device.', 'Video review', 'Public review on GitHub (sign-in required)', 'View public reviews'],
    tr: ['Videoyu değerlendir', '5 üzerinden puan', 'Puan seçin', 'Yorum', 'Bu cihaza kaydet', 'Taslak bu cihaza kaydedildi.', 'GitHub’da aç', 'Taslak bu cihazda gizli kalır. GitHub’da gönderdiğiniz değerlendirme herkese açık olur ve hesabınızla ilişkilendirilir. Gizli bilgi paylaşmayın.', 'Tarayıcı taslağı kaydedemedi.', 'Değişiklikler henüz kaydedilmedi.', 'Bu cihazdaki taslak geri yüklendi.', 'Video değerlendirmesi', 'GitHub’da herkese açık değerlendirme (oturum gerekli)', 'Herkese açık değerlendirmeleri gör'],
    ar: ['قيّم هذا الفيديو', 'التقييم من 5', 'اختر تقييمًا', 'تعليق', 'احفظ على هذا الجهاز', 'تم حفظ المسودة على هذا الجهاز.', 'افتح في GitHub', 'تبقى المسودة خاصة على هذا الجهاز. إذا أرسلت التقييم على GitHub فسيصبح عامًا ومرتبطًا بحسابك. لا تشارك معلومات سرية.', 'لم يتمكن المتصفح من حفظ المسودة.', 'لم تُحفظ التغييرات بعد.', 'تمت استعادة المسودة من هذا الجهاز.', 'تقييم الفيديو', 'تقييم عام على GitHub (يتطلب تسجيل الدخول)', 'اعرض التقييمات العامة']
  };
  const lang = document.documentElement.lang.toLowerCase().split('-')[0];
  const t = text[lang] || text.fr;
  const el = (tag, s) => {
    const node = document.createElement(tag);
    if (s !== undefined) node.textContent = s;
    return node;
  };
  // Indent every line so the comment is plain text in GitHub Markdown.
  // A zero-width break after @ additionally disables mention recognition.
  const literal = (s) => s.replace(/[\u202A-\u202E\u2066-\u2069]/g, '')
    .replace(/@/g, '@\u200B').split(/\r\n?|\n/).map(line => '    ' + line).join('\n');
  let count = 0;
  for (const host of document.querySelectorAll('[data-video-review][data-film-id]')) {
    const id = host.dataset.filmId.toUpperCase();
    if (!/^VID-\d{2,3}$/.test(id) || host.dataset.reviewReady) continue;
    host.dataset.reviewReady = 'true';
    const slug = 'video-review-' + (++count);
    const key = 'leopardo:video-review:v1:' + id;
    if (lang === 'ar') host.dir = 'rtl';
    const title = el('h3', t[0]);
    title.id = slug + '-heading';
    const form = el('form');
    form.setAttribute('aria-labelledby', title.id);
    form.className = 'video-review-form';
    const scoreLabel = el('label', t[1]);
    const score = el('select');
    score.id = slug + '-score';
    scoreLabel.htmlFor = score.id;
    score.required = true;
    const placeholder = el('option', t[2]);
    placeholder.value = '';
    score.append(placeholder);
    for (let i = 1; i <= 5; i++) {
      const option = el('option', i + ' / 5');
      option.value = String(i);
      score.append(option);
    }
    const commentLabel = el('label', t[3]);
    const comment = el('textarea');
    comment.id = slug + '-comment';
    commentLabel.htmlFor = comment.id;
    comment.rows = 3;
    comment.maxLength = 500;
    comment.setAttribute('aria-describedby', slug + '-privacy');
    const privacy = el('p', t[7]);
    privacy.id = slug + '-privacy';
    const actions = el('div');
    actions.className = 'video-review-actions';
    const save = el('button', t[4]);
    save.type = 'submit';
    const publish = el('button', t[6]);
    publish.type = 'button';
    publish.title = t[12];
    publish.setAttribute('aria-describedby', privacy.id);
    const search = new URL('https://github.com/kitokoh/leopardo-hr/issues');
    search.searchParams.set('q', 'is:issue in:title "[Media] ' + id + '"');
    const reviews = el('a', t[13]);
    reviews.href = search.href;
    const status = el('p');
    status.setAttribute('role', 'status');
    status.setAttribute('aria-live', 'polite');
    actions.append(save, publish);
    form.append(scoreLabel, score, commentLabel, comment, privacy, actions, status);
    host.append(title, form, reviews);
    try {
      const draft = JSON.parse(localStorage.getItem(key));
      if (draft && /^[1-5]$/.test(draft.score) && typeof draft.comment === 'string') {
        score.value = String(draft.score);
        comment.value = draft.comment.slice(0, comment.maxLength);
        status.textContent = t[10];
      }
    } catch (_) { /* storage can be disabled */ }
    form.addEventListener('input', () => { status.textContent = t[9]; });
    form.addEventListener('submit', (event) => {
      event.preventDefault();
      if (!/^[1-5]$/.test(score.value)) return;
      try {
        localStorage.setItem(key, JSON.stringify({ score: score.value, comment: comment.value }));
        status.textContent = t[5];
      } catch (_) { status.textContent = t[8]; }
    });
    publish.addEventListener('click', () => {
      if (!/^[1-5]$/.test(score.value)) { score.reportValidity(); return; }
      const url = new URL('https://github.com/kitokoh/leopardo-hr/issues/new');
      const scriptUrl = new URL(location.pathname, 'https://kitokoh.github.io').href;
      url.searchParams.set('title', '[Media] ' + id + ' · ' + score.value + '/5');
      url.searchParams.set('body', '### ' + t[11] + ' · ' + id + '\n\n**' + t[1] + ' :** ' + score.value + '/5\n\n' +
        scriptUrl + '\n\n### ' + t[3] + '\n\n' + literal(comment.value.trim()));
      window.open(url.href, '_blank', 'noopener,noreferrer');
    });
  }
})();
