import Products from '../pages/Products/Products';
import Reviews from '../pages/Products/ReviewsList';
import Review from '../pages/Products/Review';
import Subscription from '../pages/Subscriptions/Subscription';
import InventorySync from '../pages/Inventories/InventorySync';
import CustomerList from '../pages/Customers/CustomerList';
import CustomerMerging from '../pages/Customers/CustomerMerging';
import CustomerDetails from '../pages/Customers/CustomerDetails';
import CreateCustomer from '../pages/Customers/CreateCustomer';
import Redirects from '../pages/Redirects/Redirects';
import Collection from '../pages/Collections/Collection';
import TemplateList from "../pages/Customers/TemplateList";
import EditTemplate from "../pages/Customers/EditTemplate";
import DropshipOrdersImport from '../pages/Orders/DropshipOrdersImport';
import VendorsStatus from '../pages/Vendors/VendorsStatus';
import Subscribers from '../pages/Subscribers/Subscribers';
import GiftCardsList from '../pages/GiftCards/GiftCardsList';
import AddonGroupList from '../pages/Addons/AddonGroupList';
import CreateAddonGroup from "../pages/Addons/CreateAddonGroup";
import UpdateAddonGroup from "../pages/Addons/UpdateAddonGroup";
import ContractCustomersList from "../pages/Subscriptions/ContractCustomersList";
import SubscriptionList from "../pages/Subscriptions/SubscriptionList";
import ContractCustomer from "../pages/Subscriptions/ContractCustomer";
import BigCalendar from "../pages/BigCalendar/BigCalendar";
import BulkTag from "../pages/BulkTag/BulkTag";

const routes = [
  {
    path: '/a/products',
    exact: true,
    component: Products,
    title: 'Products'
  },
  {
    path: '/a/reviews',
    exact: true,
    component: Reviews,
    title: 'Reviews',
  },
  {
    path: '/a/reviews/:id',
    exact: true,
    component: Review,
    title: 'Review',
  },
  {
    path: '/a/reviews/products/:id',
    exact: true,
    component: Reviews,
    title: 'Product Reviews',
  },
  {
    path: '/a/inventory-sync',
    exact: true,
    component: InventorySync,
    title: 'Inventory Sync'
  },
  {
    path: '/a/customers',
    exact: true,
    component: CustomerList,
    title: 'Rewards Program / Customers'
  },
  {
    path: '/a/customers/create',
    exact: true,
    component: CreateCustomer,
    title: 'Rewards Program / Add Customer'
  },
  {
    path: '/a/customers/merge',
    exact: true,
    component: CustomerMerging,
    title: 'Rewards Program / Customers Merge',
  },
  {
    path: '/a/customers/:id',
    exact: true,
    component: CustomerDetails,
    title: 'Rewards Program / Customer details'
  },
  {
    path: '/a/upload-redirects',
    exact: true,
    component: Redirects,
    title: 'Upload Redirects'
  },
  {
    path: '/a/collection/create',
    exact: true,
    component: Collection,
    title: 'Create Collection'
  },
  {
    path: '/a/collection/:id/edit',
    exact: true,
    component: Collection,
    title: 'Edit Collection'
  },
  {
    path: '/a/contract-customers',
    exact: true,
    component: ContractCustomersList,
    title: 'Subscriptions Program / Contract Customer List'
  },
  {
    path: '/a/contracts',
    exact: true,
    component: ContractCustomer,
    title: 'Subscriptions Program / Customer Contracts'
  },
  {
    path: '/a/subscriptions',
    exact: true,
    component: SubscriptionList,
    title: 'Subscriptions Program / Subscriptions'
  },
  {
    path: '/a/subscriptions/create',
    exact: true,
    component: Subscription,
    title: 'Create Subscription'
  },
  {
    path: '/a/subscriptions/:id',
    exact: true,
    component: Subscription,
    title: 'Edit Subscription'
  },
  {
    path: '/a/templates',
    exact: true,
    component: TemplateList,
    title: 'Rewards Program / Email Templates'
  },
  {
    path: '/a/templates/:id',
    exact: true,
    component: EditTemplate,
    title: 'Rewards Program / Edit Email Template'
  },
  {
    path: '/a/orders/dropship',
    exact: true,
    component: DropshipOrdersImport,
    title: 'Dropship Orders Import'
  },
  {
    path: '/a/vendors/status',
    exact: true,
    component: VendorsStatus,
    title: 'Vendors Status'
  },
  {
    path: '/a/subscribers',
    exact: true,
    component: Subscribers,
    title: 'Manage Subscribers'
  },
  {
    path: '/a/giftcards',
    exact: true,
    component: GiftCardsList,
    title: 'Gift Cards'
  },
  {
    path: '/a/addons',
    exact: true,
    component: AddonGroupList,
    title: 'Add On Groups'
  },
  {
    path: '/a/addons/create',
    exact: true,
    component: CreateAddonGroup,
    title: 'Create Add Ons Group'
  },
  {
    path: '/a/addons/:id/edit',
    exact: true,
    component: UpdateAddonGroup,
    title: 'Edit Add On Group'
  },
  {
    path: '/a/bulk-tag',
    exact: true,
    component: BulkTag,
    title: 'Edit Collection'
  },
  {
    path: '/a/calendar',
    exact: true,
    component: BigCalendar,
    title: 'Calendar'
  }
];

export default routes;