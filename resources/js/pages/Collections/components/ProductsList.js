import React, {useEffect, useState} from 'react';
import PropTypes from 'prop-types';
import {
  Banner,
  Card,
  Icon,
  Pagination, Spinner,
  TextStyle,
  Select
} from '@shopify/polaris';
import {
  RefreshMajorMonotone,
  RepeatOrderMajorMonotone
} from '@shopify/polaris-icons';
import Product from "./Product";
import {
  GridContextProvider,
  GridDropZone,
  GridItem,
  swap
} from 'react-grid-dnd';
import {COLLECTION_SORT_TYPES} from "../../../constants";

function ProductList({
                       products,
                       page,
                       loading,
                       sortOrder,
                       setOrder,
                       handlePageChange,
                       productsOnPage,
                       handleProductsOnPageChange,
                       applyOrder,
                       search
                     }) {

  const viewportWidthForMobile = 968;

  function onChange(sourceId, sourceIndex, targetIndex) {
    const nextState = swap(products, sourceIndex, targetIndex);
    setOrder(nextState);
  }

  const selectOptions = [
    {label: '48', value: 48},
    {label: '96', value: 96},
    {label: '192', value: 192},
    {label: '240', value: 240},
    {label: '384', value: 384},
  ];
  const boxesPerRow = window.innerWidth < viewportWidthForMobile ? 2 : 3;
  const rowHeight = window.innerWidth < viewportWidthForMobile ? 230 : 290;

  const productsListDropable = (<GridContextProvider onChange={onChange}>
    <div className="container custom-container">
      <GridDropZone
        id="products"
        boxesPerRow={boxesPerRow}
        rowHeight={rowHeight}
        style={{height: Math.ceil(products.length / 3 * (rowHeight + 80)) + 'px'}}
      >
        {products.map((product) => {
          return (
            <GridItem key={product.id}>
              <Product product={product}/>
            </GridItem>
          );
        })}
      </GridDropZone>
    </div>
  </GridContextProvider>);

  const productsList = products.map((product) => {
    return <Product key={product.product_id} product={product}/>;
  });

  const loader = loading ? (<div className="products-loading">
    <Spinner accessibilityLabel="Products are loading" size="large" color="inkLightest"/>
  </div>) : null;

  return (
    <Card>
      <div className="collection-products">
        {loader}
        <div className="cp-heading">
          <TextStyle variation="strong">Collection Products:</TextStyle>
          <div style={{display: 'flex'}}>
            {sortOrder === COLLECTION_SORT_TYPES.manual ? <div className="cp-apply-order" onClick={applyOrder}>
              <span>apply order</span>
              <Icon source={RepeatOrderMajorMonotone}/>
            </div> : null}
            <div className="cp-refresh" onClick={search}>
              <span>refresh products</span>
              <Icon source={RefreshMajorMonotone}/>
            </div>
          </div>
        </div>
        <div
          className={sortOrder === COLLECTION_SORT_TYPES.manual ? "collection-products-list-dropable" : "collection-products-list"}>
          {sortOrder === COLLECTION_SORT_TYPES.manual ? productsListDropable : productsList}
          {products.length ? null : (
            <Banner title="Collection is empty">
              <p>There are no products in collection.</p>
            </Banner>
          )}
        </div>
        <div className="pagination-wrapper">
          <Pagination
            hasPrevious={page > 1}
            onPrevious={() => {
              handlePageChange('prev')
            }}
            hasNext={products.length === productsOnPage}
            onNext={() => {
              handlePageChange('next')
            }}
            label={
              <Select
                label="Show per page: "
                labelInline={true}
                disabled={!products.length}
                options={selectOptions}
                onChange={handleProductsOnPageChange}
                value={productsOnPage}
              />
            }
          />
        </div>
      </div>
    </Card>
  );
}

ProductList.defaultProps = {
  products: [],
  page: 1,
  productsOnPage: 48,
};

ProductList.propTypes = {
  products: PropTypes.array.isRequired,
  sortOrder: PropTypes.string.isRequired,
  page: PropTypes.number.isRequired,
  productsOnPage: PropTypes.number.isRequired,
  handleProductsOnPageChange: PropTypes.func.isRequired,
  handlePageChange: PropTypes.func.isRequired,
  search: PropTypes.func.isRequired,
  applyOrder: PropTypes.func.isRequired,
};

export default ProductList;
