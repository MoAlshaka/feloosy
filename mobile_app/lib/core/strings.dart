/// Arabic-first copy with an English switch. Every visible string lives here
/// so the two languages cannot drift apart.
class S {
  const S(this.ar);

  final bool ar;

  String pick(String arabic, String english) => ar ? arabic : english;

  String get appName => pick('فُلوسي', 'Feloosy');
  String get tagline => pick('فلوسك، مرتبة', 'Your money, sorted');

  String get home => pick('الرئيسية', 'Home');
  String get transactions => pick('الحركات', 'Transactions');
  String get accounts => pick('الحسابات', 'Accounts');
  String get budgets => pick('الميزانية', 'Budgets');
  String get goals => pick('الأهداف', 'Goals');
  String get debts => pick('الديون والأقساط', 'Debts');
  String get reports => pick('التقارير', 'Reports');
  String get settings => pick('الإعدادات', 'Settings');
  String get more => pick('المزيد', 'More');

  String get login => pick('تسجيل الدخول', 'Sign in');
  String get register => pick('حساب جديد', 'Create account');
  String get logout => pick('خروج', 'Sign out');
  String get email => pick('البريد الإلكتروني', 'Email');
  String get password => pick('كلمة السر', 'Password');
  String get name => pick('الاسم', 'Name');
  String get serverAddress => pick('عنوان السيرفر', 'Server address');
  String get loginSubtitle => pick('سجّل دخولك وكمّل متابعة فلوسك', 'Sign in and pick up where you left off');
  String get noAccount => pick('معندكش حساب؟', 'No account yet?');
  String get haveAccount => pick('عندك حساب؟', 'Have an account?');
  String get createAccountHint => pick('اعمل حسابك في دقيقة', 'Set up your account in a minute');
  String get pinTitle => pick('أدخل الرقم السري', 'Enter your PIN');
  String get pinSet => pick('اختار رقم سري من 4 أرقام', 'Choose a 4-digit PIN');
  String get pinConfirm => pick('أكد الرقم السري', 'Confirm your PIN');
  String get pinWrong => pick('الرقم غلط', 'Wrong PIN');
  String get useBiometrics => pick('استخدم البصمة', 'Use fingerprint');
  String get enableBiometrics => pick('فتح بالبصمة', 'Unlock with fingerprint');
  String get skip => pick('تخطي', 'Skip');

  String get totalBalance => pick('إجمالي الرصيد', 'Total balance');
  String get thisMonth => pick('هذا الشهر', 'This month');
  String get income => pick('الداخل', 'In');
  String get expense => pick('الخارج', 'Out');
  String get net => pick('الصافي', 'Net');
  String get recent => pick('آخر الحركات', 'Recent activity');
  String get quickAdd => pick('إضافة سريعة', 'Quick add');
  String get budgetProgress => pick('الميزانية', 'Budgets');
  String get upcoming => pick('أقساط وفواتير', 'Bills & installments');
  String get noTransactionsYet => pick('مفيش حركات لسه. ابدأ بأول حركة.', 'No transactions yet. Start with one.');
  String get showAll => pick('عرض الكل', 'Show all');
  String get offlineBanner => pick('مفيش اتصال — بتشوف آخر بيانات محفوظة', 'Offline - showing your last saved data');
  String get pendingBanner => pick('فيه حركات مستنية تترفع لما النت يرجع', 'Entries waiting to sync');

  String get newTransaction => pick('حركة جديدة', 'New transaction');
  String get transfer => pick('تحويل', 'Transfer');
  String get amount => pick('المبلغ', 'Amount');
  String get category => pick('التصنيف', 'Category');
  String get account => pick('الحساب', 'Account');
  String get toAccount => pick('إلى حساب', 'To account');
  String get date => pick('التاريخ', 'Date');
  String get note => pick('ملاحظة', 'Note');
  String get save => pick('حفظ', 'Save');
  String get saved => pick('تم الحفظ', 'Saved');
  String get savedOffline => pick('اتحفظت، وهترفع لما النت يرجع', 'Saved, will sync when you are back online');
  String get templates => pick('الأكثر استخداماً', 'Most used');
  String get today => pick('النهاردة', 'Today');
  String get yesterday => pick('أمس', 'Yesterday');
  String get chooseAccount => pick('اختر الحساب', 'Choose account');

  String get all => pick('الكل', 'All');
  String get search => pick('بحث', 'Search');
  String get filter => pick('تصفية', 'Filter');
  String get empty => pick('مفيش بيانات', 'Nothing here');
  String get delete => pick('حذف', 'Delete');
  String get deleteQuestion => pick('متأكد إنك عايز تحذف؟', 'Delete this?');
  String get cancel => pick('إلغاء', 'Cancel');
  String get edit => pick('تعديل', 'Edit');

  String get spent => pick('المصروف', 'Spent');
  String get spentInBudgeted => pick('المصروف في التصنيفات اللي ليها ميزانية', 'Spent in budgeted categories');
  String get unbudgeted => pick('بدون ميزانية', 'No budget');
  String get monthTotal => pick('إجمالي الشهر', 'Month total');
  String get unbudgetedTitle => pick('تصنيفات بدون ميزانية', 'Categories without a budget');
  String get unbudgetedHint => pick('مصروف الشهر في تصنيفات لسه محددتلهاش ميزانية', 'This month in categories you have not budgeted');
  String get remaining => pick('المتبقي', 'Remaining');
  String get planned => pick('المخطط', 'Planned');
  String get over => pick('تجاوزت', 'Over');
  String get close => pick('قربت تخلص', 'Close');
  String get onTrack => pick('تمام', 'On track');
  String get setBudget => pick('حدد ميزانية', 'Set a budget');
  String get budgetLimit => pick('الحد', 'Limit');
  String get copyLastMonth => pick('انسخ ميزانية الشهر اللي فات', 'Copy last month');

  String get target => pick('المطلوب', 'Target');
  String get savedAmount => pick('المتجمّع', 'Saved');
  String get monthlyNeeded => pick('محتاج شهرياً', 'Needed monthly');
  String get addMoney => pick('أضف مبلغ', 'Add money');
  String get newGoal => pick('هدف جديد', 'New goal');
  String get goalName => pick('اسم الهدف', 'Goal name');
  String get targetDate => pick('تاريخ الوصول', 'Target date');
  String get daysLeft => pick('باقي أيام', 'days left');
  String get done => pick('وصلت', 'Reached');

  String get owedByMe => pick('عليّا', 'Owed by me');
  String get owedToMe => pick('ليّا', 'Owed to me');
  String get installment => pick('قسط', 'Installment');
  String get dueDate => pick('الاستحقاق', 'Due');
  String get paid => pick('مدفوع', 'Paid');
  String get overdue => pick('متأخر', 'Overdue');
  String get markPaid => pick('تم الدفع', 'Mark paid');
  String get newDebt => pick('دين جديد', 'New debt');
  String get counterparty => pick('الطرف التاني', 'Counterparty');
  String get total => pick('الإجمالي', 'Total');
  String get installmentsCount => pick('عدد الأقساط', 'Installments');
  String get firstDue => pick('أول قسط', 'First due');
  String get direction => pick('الاتجاه', 'Direction');
  String get schedule => pick('جدول الأقساط', 'Schedule');
  String get recordAsExpense => pick('سجّلها مصروف كمان', 'Also record as expense');

  String get thisMonthVsLast => pick('الشهر ده مقابل اللي فات', 'This month vs last');
  String get topCategories => pick('أعلى التصنيفات', 'Top categories');
  String get monthlyFlow => pick('الداخل والخارج', 'Income vs expense');
  String get savingsRate => pick('نسبة التوفير', 'Savings rate');
  String get change => pick('التغيير', 'Change');

  String get language => pick('اللغة', 'Language');
  String get baseCurrency => pick('العملة الأساسية', 'Base currency');
  String get dailyNudge => pick('تذكير يومي', 'Daily reminder');
  String get nudgeTime => pick('وقت التذكير', 'Reminder time');
  String get remindBefore => pick('تذكير قبل الفواتير بـ', 'Remind before bills');
  String get days => pick('أيام', 'days');
  String get pinLock => pick('قفل بالرقم السري', 'PIN lock');
  String get biometricUnlock => pick('فتح بالبصمة', 'Fingerprint unlock');
  String get server => pick('السيرفر', 'Server');
  String get exportHint => pick('التصدير من نسخة الويب في الإعدادات', 'Export lives in the web settings');
  String get about => pick('عن التطبيق', 'About');
  String get version => pick('الإصدار', 'Version');
  String get testConnection => pick('اختبار الاتصال', 'Test connection');
  String get connected => pick('الاتصال شغال', 'Connection works');

  String get retry => pick('جرّب تاني', 'Try again');
  String get loading => pick('لحظة...', 'Loading...');
  String get error => pick('حصلت مشكلة', 'Something went wrong');
  String get add => pick('إضافة', 'Add');
  String get none => pick('بدون', 'None');
  String get uncategorized => pick('بدون تصنيف', 'Uncategorized');
  String get notifications => pick('الإشعارات', 'Notifications');

  String txType(String type) => switch (type) {
        'income' => pick('دخل', 'Income'),
        'expense' => pick('مصروف', 'Expense'),
        'transfer' => pick('تحويل', 'Transfer'),
        _ => type,
      };

  String accountType(String type) => switch (type) {
        'bank' => pick('بنك', 'Bank'),
        'wallet' => pick('محفظة', 'Wallet'),
        _ => pick('كاش', 'Cash'),
      };

  String budgetState(String state) => switch (state) {
        'over' => over,
        'warn' => close,
        _ => onTrack,
      };
}
