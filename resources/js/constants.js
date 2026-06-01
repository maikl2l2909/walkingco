const COLLECTION_TYPES = {
  manual: 'manual',
  automated: 'automated',
  automatedSql: 'automated_sql',
  automatedCsv: 'automated_csv',
};

const COLLECTION_SORT_TYPES = {
  manual: 'manual',
  bestSellers: 'best_sellers',
  titleAsc: 'title_asc',
  titleDesc: 'title_desc',
  priceAsc: 'price_asc',
  priceDesc: 'price_desc',
  dateAsc: 'date_asc',
  dateDesc: 'date_desc',
  grossMargin: 'gross_margin',
};

const ROLES = {
  admin: 'Admin',
  rewardProgram: 'Reward Program',
};

const PERMISSIONS = {
  rewardProgram: 'Reward Program',
  staffAccounts: 'Staff Accounts',
  editPoints: 'Edit customer point',
  editCertificates: 'Edit certificates',
  editCustomer: 'Edit customer',
  editEmail: 'Edit email templates',
};

export {
  COLLECTION_TYPES,
  COLLECTION_SORT_TYPES,
  ROLES,
  PERMISSIONS,
};