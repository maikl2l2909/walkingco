import React, {useState, useEffect} from "react";
import {
  Card,
  ResourceList,
  ResourceItem,
  Pagination,
} from '@shopify/polaris';
import LazyImage from "../../../helpers/LazyImage";
import {createObserver, onImageInView} from '../../../utils';
import Vendor from "./Filters/Vendor";
import Department from "./Filters/Department";
import Class from "./Filters/Class";
import ProductName from "./Filters/ProductName";
import Availability from "./Filters/Availability";

function ProductsList({searchFilter, onChangeFilterParams, products, params, handleParamsChange, onChangeParams, currentTagName, actionTag, withoutTag}) {
  const [imageObserver, setImageObserver] = useState(null);
  const [selectedItems, setSelectedItems] = useState([]);
  const [tagActionName] = useState(withoutTag ? 'Add' : 'Remove');
  
  const resourceName = {
    singular: 'product',
    plural: 'products',
  };
  
  const actionTagSelectionProducts = () => {
    actionTag(params, selectedItems);
    onChangeParams({tagId: params.tagId});
  }

  const actionTagAllProducts = () => {
    onChangeParams({tagId: params.tagId});
    actionTag(params, selectedItems, true);
  }
  
  const bulkActions = [
    {
      content: <p style={{color: 'black'}}>{tagActionName} Tags For Selected Products</p>,
      onAction: actionTagSelectionProducts,
    },
    {
      content: <p style={{color: 'black'}}>{tagActionName} Tags For All Products</p>,
      onAction: actionTagAllProducts,
    }
  ];
  
  useEffect(
    () => {
      const imageObserver = createObserver(onImageInView);
      setImageObserver(imageObserver);

      return () => {
        imageObserver.disconnect();
      }
    }, []);
  
  const onClick = (value) => {
    setSelectedItems([value]);
  }
  
  const textForEmptyProducts = !products.length ? <div className="text-empty-products" style={{width: '100%'}}>Please Select a Filter To View Products</div> : '';
  
  return (
    <div style={{width: '50%'}}><Card>
      <Card.Section>
        <div className="bulk-product-text">{`Products Tagged ${withoutTag ? 'Not' : ''} With: ${currentTagName}`}</div>
      </Card.Section>
      <Card.Section>
        <div id="product-filter">
          <div className="text-filter" style={{minWidth: '55px'}}>Filter By:</div>
          <Vendor
            params={params}
            onChangeFilterParams={onChangeFilterParams}
            vendors={searchFilter.vendor}
            onChangeParams={onChangeParams}
            withoutTag={withoutTag}
          />
          <Department
            params={params}
            onChangeFilterParams={onChangeFilterParams}
            departments={searchFilter.department}
            onChangeParams={onChangeParams}
            withoutTag={withoutTag}
          />
          <ProductName
            onChangeParams={onChangeParams}
          />
          <Availability
            onChangeParams={onChangeParams}
          />
          <Class
            params={params}
            onChangeFilterParams={onChangeFilterParams}
            classes={searchFilter.class}
            onChangeParams={onChangeParams}
            withoutTag={withoutTag}
          />
        </div>
      </Card.Section>
      <div id="bulk-tag-products-list">
        {textForEmptyProducts}
        <ResourceList
          resourceName={resourceName}
          items={products}
          renderItem={renderItem}
          selectedItems={selectedItems}
          onSelectionChange={setSelectedItems}
          bulkActions={selectedItems.length !== products.length ? [bulkActions[0]] : bulkActions}
        />
      </div>
      <Card.Section>
        <div style={products.length === 0 ? {display: 'none'} : {textAlign: 'center'}}>
          <Pagination
            hasPrevious={params.page > 1}
            onPrevious={() => {
              handleParamsChange('prevPage')
            }}
            hasNext={+params.limit === products.length}
            onNext={() => {
              handleParamsChange('nextPage')
            }}
          />
        </div>
      </Card.Section>
    </Card></div>
  );
  
  function renderItem(item) {
    const {mpId, id, image_1, product_name, currentPrice, originalPrice} = item;
    
    return (
      <ResourceItem id={id} url={false} onClick={onClick} style={{width:'20%'}}>
        <div className="bulk-tag-product-image">
          <LazyImage key={mpId} observer={imageObserver} src={image_1} alt={product_name}/>
        </div>
        <div className="product-name">{product_name}</div>
        <div className="product-price">Reg. Price: ${originalPrice}</div>
        <div className="product-price current-price">Sale Price: ${currentPrice}</div>
      </ResourceItem>
    );
  }
}

export default ProductsList;