import React, {useState, useCallback, useEffect} from 'react';
import {withRouter} from 'react-router-dom';
import {
  Card,
  Filters,
  ResourceList,
  ResourceItem,
  TextField,
  TextStyle,
  Select,
  Spinner,
  Pagination, Scrollable,
} from "@shopify/polaris";
import LazyImage from '../../helpers/LazyImage';
import useDebounce from '../../helpers/use-debounce';

import {createObserver, ucfirst, onImageInView} from '../../utils';

function Products({api}) {
  const [imageObserver, setImageObserver] = useState(null);
  const [isLoaderActive, setLoaderStatus] = useState(true);
  const [appliedFilters, setAppliedFilters] = useState([]);
  const [selectedItems, setSelectedItems] = useState([]);
  const [products, setProducts] = useState([]);
  const [browserHistoryChecked, setBrowserHistoryChecked] = useState(false);
  const [rFilter, setFilter] = useState({});
  const [settings, setSettings] = useState({});
  const debouncedQueryParams = useDebounce(rFilter, 600);

  const fetchProducts = (debouncedQueryParams) => {
    setLoaderStatus(true);
    const data = {...debouncedQueryParams};
    if (! data.hasOwnProperty('sortBy')) data.sortBy = 'ASC';
    if (! data.hasOwnProperty('limit')) data.limit = 50;
    if (! data.hasOwnProperty('page')) data.page = 1;
    api.post(`/api/products`, data, (err, res) => {
      setLoaderStatus(false);
      if (!err) {
        setProducts(res);
      }
    });
  };

  const fetchSettings = () => {
    api.get('/api/settings', (err, res) => {
      if (!err) {
        let settings = {};
        res.map((item) => {
          settings[item.key] = item.value;
        });
        setSettings(settings);
      }
    })
  };

  //handle remove tag and clear input
  const handleRemove = (filterName) => {
    if (filterName !== 'queryValue') {
      setAppliedFilters((appliedFilters) => [
        ...appliedFilters.filter((filter) => filter.key !== filterName)
      ]);
    }

    return setFilter((prevState) => ({
      ...prevState,
      ...debouncedQueryParams,
      [filterName]: null,
      page: 1,
    }));
  };

  //handle filter change
  const handleFilterChange = (filterName) => useCallback((value) => {
    let exceptions = ['queryValue', 'prevPage', 'nextPage', 'sortBy'];
    if (exceptions.indexOf(filterName) === -1) {
      setAppliedFilters((appliedFilters) => [
        ...appliedFilters.filter((filter) => filter.key !== filterName),
        {
          key: filterName,
          label: `${ucfirst(filterName)}: ${value}`,
          onRemove: () => handleRemove(filterName),
        }
      ]);
    }

    if (filterName === 'prevPage') {
      let urlParam = new URLSearchParams(location.search);
      return setFilter(prevState => ({...prevState, page: urlParam.get('page') - 1}));
    }
    if (filterName === 'nextPage') {
      let urlParam = new URLSearchParams(location.search);
      return setFilter(prevState => ({...prevState, page: +urlParam.get('page') + 1}));
    }
    return setFilter(prevState => ({...prevState, [filterName]: value, page: 1}));
  }, []);

  const handleBrowserUrl = () => {
    let queryParams = Object.entries({...debouncedQueryParams})
      .filter(([key, val]) => val !== null && val !== '' && val !== undefined)
      .map(([key, val]) => `${key}=${val}`)
      .join('&');
    if (history.pushState) {
      let newUrl = window.location.protocol + "//" + window.location.host + window.location.pathname + '?' + queryParams;
      window.history.pushState({path: newUrl}, '', newUrl);
    }
  };

  useEffect(() => {
    if (!browserHistoryChecked) {
      let filter = window.location.search
        ? window.location.search.substr(1)
        : {page: 1, limit: 50, sortBy: 'DESC'};
      if (!filter.hasOwnProperty('get') && typeof filter !== 'string') {
        filter.get = name => filter[name];
      } else {
        filter = new URLSearchParams(filter);
      }
      let filterNames = [
        'className',
        'colorName',
        'companyId',
        'departmentName',
        'tagName',
        'divisionName',
        'colorFamilyName',
        'sizeName',
        'sizeFamilyName',
        'styleId',
        'title',
        'vendorName',
        'hasImages',
        'hasInventory',
        'hasDescription',
        'hasEligible',
        'hasManualTags',
        'hasTitle',
        'clsvenstyclr',
        'departmentId',
        'divisionId',
        'classId',
        'vendorId',
        'sizeId',
        'tagGroupId',
        'tagId',
        'sizeFamilyId',
        'colorFamilyId',
        'hasOnlyOneImage',
        'missingColor',
        'inDraft',
        'notPublished',
        'exactMatch',
      ];
      let filtersApplied = filterNames.filter((filterName) => filter.get(filterName) !== null
        && filter.get(filterName) !== undefined
        && filter.get(filterName) !== '')
        .map(filterName => ({
          key: filterName,
          label: `${ucfirst(filterName)}: ${filter.get(filterName)}`,
          onRemove: () => handleRemove(filterName),
        }));

      setAppliedFilters(filtersApplied);
      setFilter({
        className: filter.get('className'),
        colorName: filter.get('colorName'),
        companyId: filter.get('companyId'),
        departmentName: filter.get('departmentName'),
        divisionName: filter.get('divisionName'),
        colorFamilyName: filter.get('colorFamilyName'),
        tagName: filter.get('tagName'),
        sizeName: filter.get('sizeName'),
        sizeFamilyName: filter.get('sizeFamilyName'),
        queryValue: filter.get('queryValue'),
        styleId: filter.get('styleId'),
        title: filter.get('title'),
        vendorName: filter.get('vendorName'),
        page: filter.get('page'),
        sortBy: filter.get('sortBy'),
        limit: filter.get('limit'),
        hasImages: filter.get('hasImages'),
        hasInventory: filter.get('hasInventory'),
        hasDescription: filter.get('hasDescription'),
        hasEligible: filter.get('hasEligible'),
        hasManualTags: filter.get('hasManualTags'),
        hasTitle: filter.get('hasTitle'),
        clsvenstyclr: filter.get('clsvenstyclr'),
        departmentId: filter.get('departmentId'),
        divisionId: filter.get('divisionId'),
        classId: filter.get('classId'),
        vendorId: filter.get('vendorId'),
        sizeId: filter.get('sizeId'),
        sizeFamilyId: filter.get('sizeFamilyId'),
        colorFamilyId: filter.get('colorFamilyId'),
        tagId: filter.get('tagId'),
        tagGroupId: filter.get('tagGroupId'),
        hasOnlyOneImage: filter.get('hasOnlyOneImage'),
        missingColor: filter.get('missingColor'),
        inDraft: filter.get('inDraft'),
        notPublished: filter.get('notPublished'),
        exactMatch: filter.get('exactMatch'),
      });
      setBrowserHistoryChecked(true);
    }
  }, []);

  useEffect(
    () => {
      fetchSettings();
      handleBrowserUrl();

      if (debouncedQueryParams && browserHistoryChecked) {
        fetchProducts(debouncedQueryParams);
      }

      const imageObserver = createObserver(onImageInView);
      setImageObserver(imageObserver);

      return () => {
        imageObserver.disconnect();
      }
    },
    [debouncedQueryParams]);

  const handlePublish = () => {
    api.post('/api/products/publish', {
      ids: selectedItems
    }, (err, res) => {
      if (!err) {
        //console.log(res);
      }
    });
  };

  const handleUnpublish = () => {
    api.post('/api/products/unpublish', {
      ids: selectedItems
    }, (err, res) => {
      if (!err) {
        // console.log(res);
      }
    });
  };

  const bulkActions = [
    {
      content: 'Publish',
      onAction: handlePublish,
    },
    {
      content: 'Unpublish',
      onAction: handleUnpublish,
    },
  ];

  const renderItem = (item) => {
    const {
      id,
      product_description,
      product_name,
      tags,
      clsvenstyclr,
      image_1,
      onSale,
      eligible,
      qty,
      currentPrice,
      brand_name,
      department_name,
      color_name,
      class_name,
      isr,
      lastPushedAt
    } = item;

    return (
      <ResourceItem
        url={false}
        id={id}
      >
        <a className="wrapper-link" href={`/a/products/${id}/edit`}>
          <div className="product-wrapper">
            <div className="icons-warning-block" style={!product_name || !product_description || !image_1 || !tags
              ? {'color': settings.background_color}
              : null}>
              {product_name ? null :
                <i className={"fa " + settings.title} aria-hidden="true" title="Empty product name"/>}
              {product_description ? null :
                <i className={"fa " + settings.description} aria-hidden="true" title="Empty description"/>}
              {image_1 ? null : <i className={"fa " + settings.images} aria-hidden="true" title="Empty image"/>}
              {tags ? null : <i className={"fa " + settings.tags} aria-hidden="true" title="Empty tags"/>}
            </div>
            <div className="product-image">
              <LazyImage key={id} observer={imageObserver} src={image_1} alt={product_name}/>
            </div>
            <div className="product-on-eligible">
              <p>{eligible}</p>
            </div>
            <div className="product-on-brand">
              <p>{brand_name}</p>
            </div>
            <div className="product-name">
              <TextStyle variation="strong">{product_name}</TextStyle>
            </div>
            <div className="product-on-color">
              <p>{color_name}</p>
            </div>
            <div className="product-clsvenstyclr">
              <p>{clsvenstyclr}</p>
            </div>
            <div className="product-on-department">
              <p>{department_name}</p>
            </div>
            <div className="product-on-class">
              <p>{class_name}</p>
            </div>
            <div className="product-on-qty">
              <p>{qty}</p>
            </div>
            <div className="product-on-isr">
              <p>{isr ? isr : 0}</p>
            </div>
            <div className="product-on-sale">
              <p>{onSale}</p>
            </div>
            <div className="product-on-price">
              <p>{currentPrice ? currentPrice : 'NULL'}</p>
            </div>
            <div className="product-on-pushdata">
              <p>{lastPushedAt ? lastPushedAt : 'NULL'}</p>
            </div>
            <span className="edit-icon"/>
          </div>
        </a>
      </ResourceItem>
    );
  };

  const filters = [
    {
      key: 'className',
      label: 'Class Name',
      filter: (
        <TextField
          label="Class Name"
          value={rFilter.className}
          onChange={handleFilterChange('className')}
          labelHidden
        />
      ),
      shortcut: false,
    },
    {
      key: 'colorName',
      label: 'Color Name',
      filter: (
        <TextField
          label="Color ID"
          value={rFilter.colorName}
          onChange={handleFilterChange('colorName')}
          labelHidden
        />
      ),
      shortcut: false,
    },
    {
      key: 'departmentName',
      label: 'Department Name',
      filter: (
        <TextField
          label="Department Name"
          value={rFilter.departmentName}
          onChange={handleFilterChange('departmentName')}
          labelHidden
        />
      ),
      shortcut: false,
    },
    {
      key: 'divisionName',
      label: 'Division Name',
      filter: (
        <TextField
          label="Division Name"
          value={rFilter.divisionName}
          onChange={handleFilterChange('divisionName')}
          labelHidden
        />
      ),
      shortcut: false,
    },
    {
      key: 'colorFamilyName',
      label: 'Color Family Name',
      filter: (
        <TextField
          label="Color Family Name"
          value={rFilter.colorFamilyName}
          onChange={handleFilterChange('colorFamilyName')}
          labelHidden
        />
      ),
      shortcut: false,
    },
    {
      key: 'tagName',
      label: 'Tag Name',
      filter: (
        <TextField
          label="Tag Name"
          value={rFilter.tagName}
          onChange={handleFilterChange('tagName')}
          labelHidden
        />
      ),
      shortcut: false,
    },
    {
      key: 'sizeName',
      label: 'Size Name',
      filter: (
        <TextField
          label="Size Name"
          value={rFilter.sizeName}
          onChange={handleFilterChange('sizeName')}
          labelHidden
        />
      ),
      shortcut: false,
    },
    {
      key: 'sizeFamilyName',
      label: 'Size Family Name',
      filter: (
        <TextField
          label="Size Family Name"
          value={rFilter.sizeFamilyName}
          onChange={handleFilterChange('sizeFamilyName')}
          labelHidden
        />
      ),
      shortcut: false,
    },
    {
      key: 'vendorName',
      label: 'Vendor Name',
      filter: (
        <TextField
          label="Vendor Name"
          value={rFilter.vendorName}
          onChange={handleFilterChange('vendorName')}
          labelHidden
        />
      ),
      shortcut: false,
    },
    {
      key: 'title',
      label: 'Product Title',
      filter: (
        <TextField
          label="Product Title"
          value={rFilter.title}
          onChange={handleFilterChange('title')}
          labelHidden
        />
      ),
      shortcut: false,
    },
    {
      key: 'clsvenstyclr',
      label: 'Clsvenstyclr',
      filter: (
        <TextField
          label="Clsvenstyclr"
          value={rFilter.clsvenstyclr}
          onChange={handleFilterChange('clsvenstyclr')}
          labelHidden
        />
      ),
      shortcut: false,
    },
    {
      key: 'hasDescription',
      label: 'Has Description',
      filter: (
        <Select
          label="Has Description"
          options={[
            {label: '', value: ''},
            {label: 'Yes', value: 'Yes'},
            {label: 'No', value: 'No'},
          ]}
          onChange={handleFilterChange('hasDescription')}
          value={rFilter.hasDescription}
          labelHidden
        />
      ),
      shortcut: false,
    },
    {
      key: 'hasEligible',
      label: 'Has Eligible',
      filter: (
        <Select
          label="Has Eligible"
          options={[
            {label: '', value: ''},
            {label: 'Yes', value: 'Yes'},
            {label: 'No', value: 'No'},
          ]}
          onChange={handleFilterChange('hasEligible')}
          value={rFilter.hasEligible}
          labelHidden
        />
      ),
      shortcut: false,
    },
    {
      key: 'hasManualTags',
      label: 'Has Manual Tags',
      filter: (
        <Select
          label="Has Manual Tags"
          options={[
            {label: '', value: ''},
            {label: 'Yes', value: 'Yes'},
            {label: 'No', value: 'No'},
          ]}
          onChange={handleFilterChange('hasManualTags')}
          value={rFilter.hasManualTags}
          labelHidden
        />
      ),
      shortcut: false,
    },
    {
      key: 'hasImages',
      label: 'Has Images',
      filter: (
        <Select
          label="Has Images"
          options={[
            {label: '', value: ''},
            {label: 'Yes', value: 'Yes'},
            {label: 'No', value: 'No'},
          ]}
          onChange={handleFilterChange('hasImages')}
          value={rFilter.hasImages}
          labelHidden
        />
      ),
      shortcut: false,
    },
    {
      key: 'hasInventory',
      label: 'Has Inventory',
      filter: (
        <Select
          label="Has Inventory"
          options={[
            {label: '', value: ''},
            {label: 'Yes', value: 'Yes'},
            {label: 'No', value: 'No'},
          ]}
          onChange={handleFilterChange('hasInventory')}
          value={rFilter.hasInventory}
          labelHidden
        />
      ),
      shortcut: false,
    },
    {
      key: 'hasTitle',
      label: 'Has Title',
      filter: (
        <Select
          label="Has Title"
          options={[
            {label: '', value: ''},
            {label: 'Yes', value: 'Yes'},
            {label: 'No', value: 'No'},
          ]}
          onChange={handleFilterChange('hasTitle')}
          value={rFilter.hasTitle}
          labelHidden
        />
      ),
      shortcut: false,
    },
    {
      key: 'colorFamilyId',
      label: 'Color Family Id',
      filter: (
        <TextField
          label="Color Family Id"
          value={rFilter.colorFamilyId}
          onChange={handleFilterChange('colorFamilyId')}
          labelHidden
        />
      ),
      shortcut: false,
    },
    {
      key: 'companyId',
      label: 'CompanyId',
      filter: (
        <Select
          label="Company ID"
          options={[
            {label: '', value: ''},
            {label: '01', value: '01'},
            {label: '02', value: '02'},
          ]}
          onChange={handleFilterChange('companyId')}
          value={rFilter.companyId}
        />
      ),
      shortcut: false,
    },
    {
      key: 'departmentId',
      label: 'Department Id',
      filter: (
        <TextField
          label="Department Id"
          value={rFilter.departmentId}
          onChange={handleFilterChange('departmentId')}
          labelHidden
        />
      ),
      shortcut: false,
    },
    {
      key: 'divisionId',
      label: 'Division Id',
      filter: (
        <TextField
          label="Division Id"
          value={rFilter.divisionId}
          onChange={handleFilterChange('divisionId')}
          labelHidden
        />
      ),
      shortcut: false,
    },
    {
      key: 'classId',
      label: 'Class Id',
      filter: (
        <TextField
          label="Class Id"
          value={rFilter.classId}
          onChange={handleFilterChange('classId')}
          labelHidden
        />
      ),
      shortcut: false,
    },
    {
      key: 'vendorId',
      label: 'Vendor Id',
      filter: (
        <TextField
          label="Vendor Id"
          value={rFilter.vendorId}
          onChange={handleFilterChange('vendorId')}
          labelHidden
        />
      ),
      shortcut: false,
    },
    {
      key: 'sizeId',
      label: 'Size Id',
      filter: (
        <TextField
          label="Size Id"
          value={rFilter.sizeId}
          onChange={handleFilterChange('sizeId')}
          labelHidden
        />
      ),
      shortcut: false,
    },
    {
      key: 'sizeFamilyId',
      label: 'Size Family Id',
      filter: (
        <TextField
          label="Size Family Id"
          value={rFilter.sizeFamilyId}
          onChange={handleFilterChange('sizeFamilyId')}
          labelHidden
        />
      ),
      shortcut: false,
    },
    {
      key: 'tagId',
      label: 'Tag Id',
      filter: (
        <TextField
          label="Tag Id"
          value={rFilter.tagId}
          onChange={handleFilterChange('tagId')}
          labelHidden
        />
      ),
      shortcut: false,
    },
    {
      key: 'tagGroupId',
      label: 'Tag Group Id',
      filter: (
        <TextField
          label="Tag Group Id"
          value={rFilter.tagGroupId}
          onChange={handleFilterChange('tagGroupId')}
          labelHidden
        />
      ),
      shortcut: false,
    },
  ];

  const filterControl = (
    <Filters
      queryValue={rFilter.queryValue}
      filters={filters}
      appliedFilters={appliedFilters}
      onQueryChange={handleFilterChange('queryValue')}
      onQueryClear={() => handleRemove('queryValue')}
      onClearAll={() => {
        setAppliedFilters([]);
        setFilter({
          title: null,
          companyId: '',
          vendorName: null,
          className: null,
          colorName: null,
          divisionName: null,
          colorFamilyName: null,
          tagName: null,
          sizeName: null,
          sizeFamilyName: null,
          departmentName: null,
          styleId: null,
          queryValue: null,
          hasImage: '',
          hasDescription: '',
          hasEligible: '',
          hasManualTags: '',
          hasTitle: '',
          hasInventory: '',
          clsvenstyclr: null,
          departmentId: '',
          divisionId: '',
          classId: '',
          vendorId: '',
          sizeId: '',
          sizeFamilyId: '',
          tagId: '',
          hasOnlyOneImage: '',
          missingColor: '',
          inDraft: '',
          notPublished: '',
          exactMatch: '',
        });
      }}
    >
    </Filters>
  );

  return (
    <div className="product-box">
      <Card>
        <Card.Section title="Products">
          <div className="list-wrapper">
            {isLoaderActive ? <span id="loader"><Spinner size="large" color="teal"/></span> : null}
            <div className="product-wrapper">
              <div className="product-on-eligible product-on-eligible-heading">
                Eligible
              </div>
              <div className="product-on-brand product-on-brand-heading">
                Brand name
              </div>
              <div className="product-name product-name-heading">
                Title
              </div>
              <div className="product-on-color product-on-color-heading">
                Color name
              </div>
              <div className="product-clsvenstyclr product-clsvenstyclr-heading">
                Clsvenstyclr
              </div>
              <div className="product-on-department product-on-department-heading">
                Department name
              </div>
              <div className="product-on-class product-on-class-heading">
                Class name
              </div>
              <div className="product-on-qty product-on-qty-heading">
                Qty
              </div>
              <div className="product-on-isr product-on-isr-heading">
                ISR
              </div>
              <div className="product-on-sale product-on-sale-heading">
                On sale
              </div>
              <div className="product-on-price product-on-price-heading">
                Price
              </div>
              <div className="product-on-pushdata product-on-pushdata-heading">
                Last pushed at
              </div>
            </div>
            <ResourceList
              resourceName={{singular: 'product', plural: 'products'}}
              items={products}
              renderItem={renderItem}
              selectedItems={selectedItems}
              onSelectionChange={setSelectedItems}
              bulkActions={bulkActions}
              filterControl={filterControl}
              sortValue={rFilter.sortBy}
              sortOptions={[
                {label: 'Newest update', value: 'DESC'},
                {label: 'Oldest update', value: 'ASC'},
              ]}
              onSortChange={handleFilterChange('sortBy')}
            />
          </div>
        </Card.Section>
        <Card.Section>
          <div style={{textAlign: 'center'}}>
            <Pagination
              hasPrevious={+rFilter.page > 1}
              onPrevious={handleFilterChange('prevPage')}
              hasNext={+rFilter.limit === products.length}
              onNext={handleFilterChange('nextPage')}
            />
          </div>
        </Card.Section>
      </Card>
    </div>
  );
}

export default withRouter(Products);