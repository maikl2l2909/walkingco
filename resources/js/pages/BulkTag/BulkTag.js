import React, {useCallback, useEffect, useState} from "react";
import ProductsList from "./components/ProductsList";
import SearchTags from "./components/SearchTags";
import {showMessage} from "../../utils";
import AddTagModal from "./components/AddTagModal";

function BulkTag({api}) {
  const [tags, setTags] = useState([]);
  const [tagGroups, setTagGroups] = useState([]);
  const [products, setProducts] = useState([]);
  const [productsWithoutTag, setProductsWithoutTag] = useState([]);
  const [params, setParams] = useState({page: 1, limit: 50, tagId: null, vendorId: null, departmentId: null, productName: null, classId: null, availability: null, withoutTag: false});
  const [paramsWithoutTag, setParamsWithoutTag] = useState({page: 1, limit: 50, tagId: null, vendorId: null, departmentId: null, productName: null, classId: null, availability: null, withoutTag: true});
  const [currentTagName, setCurrentTagName] = useState('(not selected)');
  const [filterParams, setFilterParams] = useState({tagId: null, filterName: null, withoutTag: false});
  const [searchFilter, setSearchFilter] = useState({vendor: [], department: [], class: []});
  const [searchFilterWithoutTag, setSearchFilterWithoutTag] = useState({vendor: [], department: [], class: []});
  const [activeModal, setActiveModal] = useState(false);
  
  const onChangeParams = value => setParams(p => ({...p,...value}));
  const onChangeParamsWithoutTag = value => setParamsWithoutTag(p => ({...p,...value}));
  const onChangeFilterParams = value => setFilterParams(p => ({...p, ...value}));
  const handleChangeModal = useCallback(() => {
    setActiveModal(!activeModal);
  }, [activeModal]);
  const activatorModal = <button onClick={handleChangeModal} className="btn-add-new-tag">Add New Tag</button>;
  
  const fetchTags = () => {
    api.get(`/api/tags/index`, (err, res) => {
      if (!err) {
        setTags(res.tags);
        setTagGroups(res.tagGroups);
      }
    });
  }
  
  const fetchProducts = (params) => {
    api.post(`/api/tags/products`, {params}, (err, res) => {
      if (!err) {
        if (res.products) {
          setProducts(res.products);
        } else {
          setProductsWithoutTag(res.productsWithoutTag);
        }
      }
    })
  }
  
  const fetchFilter = () => {
    api.post(`/api/tags/filter`, {filterParams}, (err, res) => {
      if (!err) {
        if (filterParams['withoutTag']) {
          setSearchFilterWithoutTag(v => ({...v, ...res}))
        } else {
          setSearchFilter(v => ({...v, ...res}));
        }
      }
    })
  }
  
  const deleteTag = (params, selectedProducts, deleteAll = false) => {
    api.post(`/api/tags/delete-tag`, {params: params, productClsvenstys: selectedProducts, deleteAll: deleteAll}, (err, res) => {
      if (!err) {
        return showMessage('Success', res.message, 'success');
      }
      return showMessage('Error', err.message, 'error');
    })
  }
  
  const addTag = (params, selectedProducts, addAll = false) => {
    api.post(`/api/tags/add-tag`, {params: params, productClsvenstys: selectedProducts, addAll: addAll}, (err, res) => {
      if (!err) {
        return showMessage('Success', res.message, 'success');
      }
      return showMessage('Error', err.message, 'error');
    })
  }
  
  const createTag = (data) => {
    api.post(`/api/tags/create-tag`, {data}, (err, res) => {
      if (!err) {
        return showMessage('Success', res.message, 'success');
      }
      return showMessage('Error', err.message, 'error');
    })
  }
  
  const createTagGroup = (data) => {
    api.post(`/api/tags/create-tag-group`, {data}, (err, res) => {
      if (!err) {
        return showMessage('Success', res.message, 'success');
      }
      return showMessage('Error', err.message, 'error');
    })
  }
  
  const handleParamsChange = (value) => {
    if (value === 'nextPage') {
      const page = +params.page + 1;
      onChangeParams({page});
    } else if (value === 'prevPage') {
      const page = +params.page - 1;
      onChangeParams({page});
    }
  }
  
  useEffect(() => {
    fetchTags();
  }, []);
  
  useEffect(() => {
    if (params.tagId !== null) {
      fetchProducts(params);
      tags.find((tag) => {
        if (tag.value === params['tagId']) {
          setCurrentTagName(tag.label);
        }
      })
    }
  }, [params]);
  
  useEffect(() => {
    if (paramsWithoutTag.tagId !== null && (paramsWithoutTag.vendorId || paramsWithoutTag.departmentId || paramsWithoutTag.productName || paramsWithoutTag.classId)) {
      fetchProducts(paramsWithoutTag);
    }
  }, [paramsWithoutTag]);
  
  useEffect(() => {
    if (params.tagId !== null) {
      fetchFilter();
    }
  }, [filterParams]);
  
  return (
    <div id="bulk-tags-products-with-tag">
      <div className="select-and-add-tag">
        <SearchTags
          tags={tags}
          onChangeParams={onChangeParams}
          onChangeParamsWithoutTag={onChangeParamsWithoutTag}
          params={params}
        />
        <span>or</span>
        {activatorModal}
      </div>
      <div id="products-list-tags">
        <ProductsList
          searchFilter={searchFilter}
          onChangeFilterParams={onChangeFilterParams}
          products={products}
          params={params}
          handleParamsChange={handleParamsChange}
          onChangeParams={onChangeParams}
          currentTagName={currentTagName}
          actionTag={deleteTag}
          withoutTag={false}
        />
        <ProductsList
          searchFilter={searchFilterWithoutTag}
          onChangeFilterParams={onChangeFilterParams}
          products={productsWithoutTag}
          params={paramsWithoutTag}
          handleParamsChange={handleParamsChange}
          onChangeParams={onChangeParamsWithoutTag}
          currentTagName={currentTagName}
          actionTag={addTag}
          withoutTag={true}
        />
      </div>
      <AddTagModal
        handleChange={handleChangeModal}
        activator={activatorModal}
        active={activeModal}
        tagGroups={tagGroups}
        tags={tags}
        onChangeParams={onChangeParams}
        createTag={createTag}
        createTagGroup={createTagGroup}
        fetchTags={fetchTags}
      />
    </div>
    
  );
}

export default BulkTag;