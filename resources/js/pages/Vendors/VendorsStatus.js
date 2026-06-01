import React, {useState, useEffect} from 'react';
import {withRouter} from 'react-router-dom';
import {
  Card,
  DataTable,
  Icon,
  Pagination,
  SkeletonBodyText,
  Spinner,
} from "@shopify/polaris";
import {
  SortMinor
} from '@shopify/polaris-icons';
import Link from "../../components/Link";
import {showMessage} from "../../utils";

function VendorsStatus({api}) {
  const [isLoaderActive, setLoaderStatus] = useState(false);
  const [vendors, setVendors] = useState([]);
  const [sortOrder, setSortOrder] = useState('ASC');
  const [paginator, setPaginator] = useState({
    page: 1,
    limit: 50,
  });

  useEffect(() => {
    fetchVendors();
  }, [paginator]);

  const fetchVendors = (column) => {
    setLoaderStatus(true);
    let queryString = `page=${paginator.page}&limit=${paginator.limit}`;

    if (column && sortOrder !== '') {
      queryString += `&sort_by=${column}&order=${sortOrder}`;
    }

    api.get(`/api/vendors/status?${queryString}`, (err, res) => {
      if (!err) {
        setVendors(res);
      } else {
        showMessage('Error', 'Getting vendors failed!', 'error');
      }
      setLoaderStatus(false);
    });
  };

  const fetchSortedVendors = (column) => {
    if (sortOrder !== 'DESC') {
      setSortOrder('DESC');
    } else {
      setSortOrder('ASC');
    }
    fetchVendors(column);
  };

  const handlePageChange = (direction) => {
    if (direction === 'next') {
      setPaginator({...paginator, page: paginator.page + 1});
    } else {
      setPaginator({...paginator, page: paginator.page - 1});
    }
  };

  const rows = () => {
    return vendors.map((v) => {
      return [
        v['brand_name'],
        <Link url={`/a/products?vendorName=${v['brand_name']}&page=1&sortBy=DESC&limit=50&exactMatch=true`}
              external={true}>{v['products']}</Link>,
        <Link url={`/a/products?vendorName=${v['brand_name']}&hasOnlyOneImage=Yes&page=1&sortBy=DESC&limit=50&exactMatch=true`}
              external={true}>{v['has_only_one_image']}</Link>,
        <Link url={`/a/products?vendorName=${v['brand_name']}&hasImages=No&page=1&sortBy=DESC&limit=50&exactMatch=true`}
              external={true}>{v['missing_images']}</Link>,
        <Link url={`/a/products?vendorName=${v['brand_name']}&hasDescription=No&page=1&sortBy=DESC&limit=50&exactMatch=true`}
              external={true}>{v['missing_description']}</Link>,
        <Link url={`/a/products?vendorName=${v['brand_name']}&missingColor=Yes&page=1&sortBy=DESC&limit=50&exactMatch=true`}
              external={true}>{v['missing_color']}</Link>,
        <Link url={`/a/products?vendorName=${v['brand_name']}&inDraft=Yes&page=1&sortBy=DESC&limit=50&exactMatch=true`}
              external={true}>{v['in_draft']}</Link>,
        <Link url={`/a/products?vendorName=${v['brand_name']}&notPublished=Yes&page=1&sortBy=DESC&limit=50&exactMatch=true`}
              external={true}>{v['not_published']}</Link>,
      ];
    })
  };

  const getHeading = () => {
    return [
      'Brand Name',
      'Products',
      'Has Only One Image',
      'Missing Images',
      'Missing Description',
      'Missing Color',
      'In Draft',
      'Not Published'
    ].map(item => {
      const id = item.toLowerCase().replace(/ /g, '_');
      return (<span style={{display: 'flex', cursor: 'pointer'}} id={id} onClick={() => fetchSortedVendors(id)}>
          {item}<Icon source={SortMinor} color="inkLighter"/>
      </span>);
    });
  };

  const dataTable = vendors.length !== 0 ? (<DataTable
    columnContentTypes={[
      'text',
      'text',
      'text',
      'text',
      'text',
      'text',
      'text',
      'text',
    ]}
    headings={getHeading()}
    rows={rows()}
  />) : <SkeletonBodyText />;

  const loader = isLoaderActive ?
    (<span id="loader" className="vendors__loader"><Spinner size="large" color="teal"/></span>) : null;

  return (
    <div className="vendors__status">
      <Card>
        <Card.Section>
          <div className="vendors__table">
            {loader}
            {dataTable}
          </div>
        </Card.Section>
        <Card.Section>
          <div style={{textAlign: 'center'}}>
            <Pagination
              hasPrevious={paginator.page > 1}
              onPrevious={() => handlePageChange('prev')}
              hasNext={paginator.limit === vendors.length}
              onNext={() => handlePageChange('next')}
            />
          </div>
        </Card.Section>
      </Card>
    </div>
  );
}

export default withRouter(VendorsStatus);